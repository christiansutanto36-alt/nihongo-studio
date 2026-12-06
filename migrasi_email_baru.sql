-- jalankan SEKALI di DBeaver (database nihongo_studio), utk fitur ganti email
ALTER TABLE tb_user ADD COLUMN email_baru VARCHAR(100) NULL AFTER otp_dikirim;
