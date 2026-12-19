<!doctype html>
<html lang="vi">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mộc / Chăm sóc da</title>
<link rel="stylesheet" href="shop.css">
<header><a class="logo" href="?">mộc<span>.</span></a><nav>
<a href="?">Cửa hàng</a>
<?php if ($user): ?>
<a href="?page=orders">Đơn hàng</a>
<?php if($admin): ?><a href="?page=admin">Quản trị</a><?php endif ?>
<form method="post"><?=token()?><button name="action" value="logout" class="link">Đăng xuất</button></form>
<?php else: ?><a href="?page=login">Đăng nhập</a><?php endif ?>
<a class="bag" href="?page=cart">Giỏ hàng · <?=array_sum($cart)?></a>
</nav></header>
<main>
<?php if(isset($_SESSION['flash'])): ?><p role="alert"><?=h($_SESSION['flash'])?></p><?php unset($_SESSION['flash']); endif ?>
<?php if ($page==='login'): ?>
<section class="narrow"><small>Tài khoản Mộc</small><h1>Xin chào.</h1>
<form class="panel" method="post"><?=token()?>
<label>Email<input name="email" type="email" autocomplete="email" required></label>
<label>Mật khẩu · tối thiểu 10 ký tự<input name="password" type="password" minlength="10" maxlength="72" required></label>
<button name="action" value="login">Đăng nhập</button>
<button name="action" value="register" class="secondary">Tạo tài khoản</button>
</form></section>
<?php elseif($page==='cart'): ?>
<h1>Giỏ hàng</h1>
<?php $total=0; foreach ($cart as $id=>$qty): $p=$products[$id];$total+=$qty*$p['price']; ?>
<form method="post" class="line"><?=token()?><input type="hidden" name="id" value="<?=$id?>">
<b><?=h($p['title'])?></b><span><?=price($p['price']*$qty)?></span>
<label>Số lượng <input type="number" name="qty" min="0" max="99" value="<?=$qty?>" required></label>
<button name="action" value="set">Cập nhật</button></form>
<?php endforeach ?>
<?php if ($cart): ?>
<p>Đặt số lượng về 0 để xóa sản phẩm.</p>
<h2>Tổng cộng · <?=price($total)?></h2>
<?php if($user): ?>
<form method="post" class="panel"><?=token()?><input type="hidden" name="total" value="<?=$total?>">
<label>Địa chỉ nhận hàng mẫu<input name="address" placeholder="Số 1, Đường Mẫu, Đà Nẵng" required maxlength="100"></label>
<button name="action" value="checkout">Đặt hàng · Trả khi nhận</button>
</form>
<?php else: ?><a class="bag" href="?page=login">Đăng nhập để đặt hàng</a><?php endif ?>
<?php else: ?><p>Giỏ hàng đang trống.</p><?php endif ?>
<p><a href="?">← Tiếp tục mua sắm</a></p>
<?php elseif($page==='admin' || $page==='orders'): ?>
<?php if ($page==='admin'): ?>
<h1>Kho hàng</h1>
<?php foreach ($products as $p): ?>
<form method="post" class="line"><?=token()?><input type="hidden" name="id" value="<?=$p['id']?>">
<b><?=h($p['title'])?></b>
<label>Giá (₫) <input name="price" type="number" min="1" max="100000000" value="<?=$p['price']?>" required></label>
<label>Tồn kho <input name="stock" type="number" min="0" max="9999" value="<?=$p['stock']?>" required></label>
<button name="action" value="inventory">Lưu</button></form>
<?php endforeach;endif ?>
<h1><?=$page==='admin'?'Tất cả đơn hàng':'Đơn hàng của tôi'?></h1>
<?php $orders=($page==='admin'?$this->query('SELECT * FROM orders ORDER BY id DESC'):$this->query('SELECT * FROM orders WHERE user=? ORDER BY id DESC',[$user['id']]))->fetchAll();
if (!$orders) echo '<p>Chưa có đơn hàng.</p>';
foreach ($orders as $o): ?>
<section class="panel"><small>Đơn #<?=$o['id']?> · <?=h($o['state'])?></small>
<h2><?=price($o['total'])?></h2>
<?php foreach ($this->query('SELECT p.title,i.qty,i.price FROM items i JOIN products p ON p.id=i.product WHERE i.sale=?',[$o['id']]) as $line): ?>
<div><?=h($line['title'])?> · <?=$line['qty']?> × <?=price($line['price'])?></div>
<?php endforeach ?>
<p><?=h($o['address'])?> · <?=h($o['created'])?> UTC</p>
<?php if ($page==='admin' && $o['state']!=='Hoàn tất'): ?>
<form method="post"><?=token()?><input type="hidden" name="id" value="<?=$o['id']?>"><input type="hidden" name="state" value="<?=h($o['state'])?>">
<button name="action" value="advance"><?=$o['state']==='Mới'?'Giao hàng':'Xác nhận đã giao'?></button></form>
<?php endif ?></section>
<?php endforeach ?>
<?php else: ?>
<div class="intro"><div><small>Mộc &nbsp; / &nbsp; Bộ sưu tập chăm sóc da</small><h1>Mỗi ngày một chút.</h1></div>
<form class="search" method="get"><input aria-label="Tìm sản phẩm" placeholder="Tên sản phẩm" name="q" value="<?=h($q)?>"><button>Tìm</button></form></div>
<nav class="cat"><?php foreach (['','Làm sạch','Dưỡng ẩm','Chống nắng'] as $c): ?><a href="?category=<?=rawurlencode($c)?>" class="<?=$c===$category?'active':''?>"><?=$c?:'Tất cả'?></a><?php endforeach ?></nav>
<div class="grid">
<?php $shown=0;foreach($products as $p):
if (($category && $category!==$p['category']) || ($q!=='' && !preg_match('~'.preg_quote($q,'~').'~iu',$p['title'].' '.$p['detail']))) continue;
$shown++; ?>
<article><div aria-hidden="true" class="art <?=h($p['tone'])?>"><div class="bottle shape<?=$p['id']?>">mộc.<small>0<?=$p['id']?></small></div></div>
<h2><?=h($p['title'])?></h2><p><?=h($p['detail'])?></p>
<form class="buy" method="post"><?=token()?><input type="hidden" name="id" value="<?=$p['id']?>">
<b><?=price($p['price'])?></b><button name="action" value="add" <?=$p['stock']?'':'disabled'?>><?=$p['stock']?'+ Thêm vào giỏ':'Hết hàng'?></button>
</form></article>
<?php endforeach;if(!$shown) echo '<p>Không tìm thấy sản phẩm.</p>'; ?>
</div>
<?php endif ?>
</main>
<footer>Henry Le · Bản thử nghiệm, không giao hàng hoặc thu tiền thật. Chỉ dùng dữ liệu giả lập.</footer>
</html>
