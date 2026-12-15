CREATE TABLE IF NOT EXISTS "#__ohdear_options" (
  "name" varchar(191) NOT NULL,
  "value" text NOT NULL,
  "expires_at" bigint DEFAULT NULL,
  PRIMARY KEY ("name")
);
