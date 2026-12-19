<?php
declare(strict_types=1);

function database(): PDO {
    $file = getenv('STORE_DB') ?: dirname(__DIR__).'/var/store.sqlite';
    if (!is_dir(dirname($file))) mkdir(dirname($file),0700,true);
    $db = new PDO('sqlite:'.$file,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
    if (!$db->query("SELECT count(*) FROM sqlite_master WHERE name='products'")->fetchColumn())
        $db->exec('BEGIN;'.file_get_contents(__DIR__.'/schema.sql').'COMMIT;');
    return $db;
}
function h($text): string {
    return htmlspecialchars((string)$text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}
function price($amount): string {return number_format((float)$amount,0,',','.').' ₫';}
function field(string $key): string {return is_string($_POST[$key]??null)?$_POST[$key]:'';}
function number(string $key,int $min,int $max): int {
    $v=filter_var(field($key),FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    if ($v===false) throw new DomainException('Giá trị ngoài phạm vi cho phép.');
    return $v;
}
function token(): string {
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
function requireAccess(bool $allowed): void {
    if (!$allowed) { http_response_code(403);exit('Không có quyền truy cập.'); }
}
class App {
    private PDO $db;
    private array $products=[];
    private array|false $user;
    private function query(string $sql, array $params=[]): PDOStatement {
        $st=$this->db->prepare($sql);
        $st->execute($params);
        return $st;
    }
    private function resetIdentity(?int $id): void {
        session_regenerate_id(true);
        $_SESSION=['uid'=>$id,'csrf'=>bin2hex(random_bytes(32)),'cart'=>$id ? $_SESSION['cart'] : []];
    }
    private function checkout(): void {
        requireAccess((bool)$this->user);
        $address=trim(field('address'));
        if (!$address || strlen($address)>350 || !$_SESSION['cart'])
            throw new DomainException('Kiểm tra giỏ hàng và địa chỉ nhận hàng.');
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $this->query('INSERT INTO orders(user,address,total) VALUES(?,?,0)',[$this->user['id'],$address]);
            $sale=$this->db->lastInsertId();
            $total=0;
            foreach ($_SESSION['cart'] as $id=>$qty) {
                $p=$this->query('SELECT * FROM products WHERE id=?',[$id])->fetch();
                if (!$p || $qty>$p['stock'] || $qty<1 || $p['price']!==$this->products[$id]['price'])
                    throw new DomainException('Giá hoặc số lượng đã thay đổi. Vui lòng kiểm tra lại giỏ.');
                $total+=$qty*$p['price'];
                $this->query('UPDATE products SET stock=stock-? WHERE id=?',[$qty,$id]);
                $this->query('INSERT INTO items VALUES(?,?,?,?)',[$sale,$id,$p['price'],$qty]);
            }
            if ((string)$total!==field('total')) throw new DomainException('Tổng tiền đã thay đổi. Vui lòng kiểm tra lại.');
            $this->query('UPDATE orders SET total=? WHERE id=?',[$total,$sale]);
            $this->db->exec('COMMIT');
            $_SESSION['cart']=[];
        } catch(Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }
    private function perform(string $action): string {
        requireAccess(hash_equals($_SESSION['csrf'],field('csrf')));
        if ($action==='logout') { $this->resetIdentity(null);return 'home'; }
        if (in_array($action,['register','login'],true)) {
            $email=strtolower(trim(field('email')));
            $pw=field('password');
            if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || strlen($pw)<10 || strlen($pw)>72 || str_contains($pw,"\0"))
                throw new DomainException('Nhập email và mật khẩu từ 10 đến 72 byte.');
            if ($action==='register') {
                $st=$this->query('INSERT OR IGNORE INTO users(email,digest) VALUES(?,?)',[$email,password_hash($pw,PASSWORD_DEFAULT)]);
                if (!$st->rowCount()) throw new DomainException('Không thể đăng ký email này.');
            }
            $u=$this->query('SELECT * FROM users WHERE email=?',[$email])->fetch();
            if (!$u || !password_verify($pw,$u['digest'])) throw new DomainException('Email hoặc mật khẩu không đúng.');
            $this->resetIdentity($u['id']);
            return $_SESSION['cart']?'cart':'home';
        }
        if ($action==='checkout') { $this->checkout();return 'orders'; }
        if ($action==='advance') {
            requireAccess(!empty($this->user['admin']));
            $this->query("UPDATE orders SET state=CASE state WHEN 'Mới' THEN 'Đang giao' ELSE 'Hoàn tất' END WHERE id=? AND state=?", [number('id',1,PHP_INT_MAX),field('state')]);
            return 'admin';
        }
        $id=number('id',1,PHP_INT_MAX);
        if (!isset($this->products[$id])) throw new DomainException('Không tìm thấy sản phẩm.');
        if ($action==='inventory') {
            requireAccess(!empty($this->user['admin']));
            $this->query('UPDATE products SET price=?,stock=? WHERE id=?',[number('price',1,100000000),number('stock',0,9999),$id]);
            return 'admin';
        }
        if (!in_array($action,['add','set'],true)) throw new DomainException('Thao tác không hợp lệ.');
        $qty=$action==='add'?1+($_SESSION['cart'][$id]??0):number('qty',0,99);
        if ($qty>min(99,$this->products[$id]['stock'])) throw new DomainException('Không đủ hàng trong kho.');
        if ($qty) $_SESSION['cart'][$id]=$qty; else unset($_SESSION['cart'][$id]);
        return 'cart';
    }
    public function run(): void {
        $this->db=database();
        $_SESSION['csrf']??=bin2hex(random_bytes(32));
        $_SESSION['cart']??=[];
        $this->user=$this->query('SELECT id,email,admin FROM users WHERE id=?',[$_SESSION['uid']??null])->fetch();
        foreach ($this->query('SELECT * FROM products ORDER BY id') as $row) $this->products[$row['id']]=$row;
        $page=is_string($_GET['page']??null)?$_GET['page']:'home';
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            try { $page=$this->perform(field('action')); }
            catch (DomainException $ex) { $_SESSION['flash']=$ex->getMessage(); }
            header('Location: ?page='.rawurlencode($page),true,303);exit;
        }
        $admin=!empty($this->user['admin']);
        if ($page==='admin') requireAccess($admin);
        if ($page==='orders') requireAccess((bool)$this->user);
        $cart=$_SESSION['cart'];
        $products=$this->products;
        $user=$this->user;
        $q=is_string($_GET['q']??null)?trim($_GET['q']):'';
        $category=$_GET['category']??'';
        require __DIR__.'/view.php';
    }
}
