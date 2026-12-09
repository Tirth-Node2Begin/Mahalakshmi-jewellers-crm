-- Rate feed: the third way a fetch can start.
--
-- `cron` is the scheduled morning job, `manual` is the Fetch now button, and
-- `auto` is the Rates page checking for itself when it is opened and today has
-- no rate yet. Keeping it apart from `cron` matters when reading the log: a run
-- that happened because a cashier opened a page at 9:05 explains a very
-- different pattern of hits on IBJA than the scheduled job does.
ALTER TABLE rate_feed_runs
  MODIFY COLUMN trigger_type ENUM('cron','manual','auto') NOT NULL DEFAULT 'cron';
