CREATE TABLE IF NOT EXISTS users(
 id INTEGER PRIMARY KEY, email TEXT UNIQUE NOT NULL, digest TEXT NOT NULL,
 admin INTEGER NOT NULL DEFAULT 0 CHECK(admin IN (0,1))
);
CREATE TABLE IF NOT EXISTS products(
 id INTEGER PRIMARY KEY, title TEXT NOT NULL, category TEXT NOT NULL,
 price INTEGER NOT NULL CHECK(price>0), stock INTEGER NOT NULL CHECK(stock>=0),
 detail TEXT NOT NULL, tone TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS orders(
 id INTEGER PRIMARY KEY, user INTEGER NOT NULL REFERENCES users(id),
 address TEXT NOT NULL, state TEXT NOT NULL DEFAULT 'Mới', total INTEGER NOT NULL,
 created TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS items(
 sale INTEGER REFERENCES orders(id), product INTEGER REFERENCES products(id),
 price INTEGER NOT NULL, qty INTEGER NOT NULL CHECK(qty>0), PRIMARY KEY(sale,product)
);
INSERT OR IGNORE INTO products VALUES
 (1,'Sương Mai','Làm sạch',189000,20,'Gel rửa mặt dịu nhẹ · 150 ml','sage'),
 (2,'Hồng Trà','Dưỡng ẩm',315000,12,'Tinh chất cấp ẩm · 30 ml','rose'),
 (3,'Nắng Sớm','Chống nắng',265000,24,'Kem chống nắng SPF 50 · 50 ml','honey'),
 (4,'Trà Xanh','Làm sạch',220000,25,'Dầu tẩy trang · 120 ml','sage'),
 (5,'Hoa Bưởi','Dưỡng ẩm',245000,15,'Sữa dưỡng thể · 180 ml','honey'),
 (6,'Mây Hồng','Dưỡng ẩm',295000,9,'Kem dưỡng da · 50 ml','rose');
