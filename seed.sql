USE pocket_ledger;

-- Demo user (email: demo@local, mobile: 9999999999, password: Password@123)
INSERT INTO users (name, email, mobile, password_hash, created_at)
VALUES ('Demo User', 'demo@local', '9999999999', '$2y$10$mqg9JKExlxoB7GSjmVmGEOd9JKvJnprOHczH.JmO83nxvW/S60FSa', NOW());

SET @uid = LAST_INSERT_ID();

INSERT INTO transactions (user_id, type, amount, category, note, tx_date, payment_mode, counterparty, created_at, updated_at) VALUES
(@uid, 'credit', 25000, 'Salary', 'August salary', DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'bank', 'ACME Corp', NOW(), NOW()),
(@uid, 'debit',  8200,  'Rent', 'Monthly apartment rent', DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'bank', 'Landlord', NOW(), NOW()),
(@uid, 'debit',  3200,  'Groceries', 'Supermarket', DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'card', 'BigMart', NOW(), NOW()),
(@uid, 'debit',  1500,  'Utilities', 'Electricity bill', DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'upi', 'PowerCo', NOW(), NOW()),
(@uid, 'credit', 5000,  'Freelance', 'Side project', DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'upi', 'Client A', NOW(), NOW()),
(@uid, 'debit',  1200,  'Transport', 'Fuel', DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'cash', 'Fuel Pump', NOW(), NOW()),
(@uid, 'debit',  900,   'Food', 'Dinner out', DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'card', 'Restaurant', NOW(), NOW()),
(@uid, 'credit', 3000,  'Reimbursement', 'Office travel', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'bank', 'ACME Corp', NOW(), NOW()),
(@uid, 'debit',  2200,  'Shopping', 'Clothes', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'card', 'Mall Store', NOW(), NOW()),
(@uid, 'debit',  700,   'Entertainment', 'Movie + snacks', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'upi', 'Cineplex', NOW(), NOW()),
(@uid, 'credit', 1500,  'Gift', 'Gift from friend', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'cash', 'Friend', NOW(), NOW()),
(@uid, 'debit',  600,   'Health', 'Pharmacy', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'upi', 'MedStore', NOW(), NOW());
