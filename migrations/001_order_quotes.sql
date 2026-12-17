ALTER TABLE `orders`
  ADD COLUMN `quote_status` ENUM('not_required', 'pending', 'awaiting_customer', 'accepted')
    NOT NULL DEFAULT 'not_required' AFTER `quoted_price`,
  ADD COLUMN `quote_min` DECIMAL(12,2) NULL AFTER `quote_status`,
  ADD COLUMN `quote_max` DECIMAL(12,2) NULL AFTER `quote_min`,
  ADD COLUMN `quote_amount` DECIMAL(12,2) NULL AFTER `quote_max`,
  ADD COLUMN `quote_note` VARCHAR(500) NULL AFTER `quote_amount`,
  ADD COLUMN `admin_fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 60.00 AFTER `admin_fee_amount`;
