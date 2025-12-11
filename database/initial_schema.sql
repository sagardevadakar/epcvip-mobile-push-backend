CREATE TABLE devices (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NULL,                     -- optional: if your system has users
    device_token VARCHAR(255) NOT NULL,      -- FCM/APNs token received from app
    sns_endpoint_arn VARCHAR(500) NOT NULL,  -- ARN returned by AWS SNS
    platform VARCHAR(20) NOT NULL,           -- 'android' | 'ios'
    app_version VARCHAR(50) NULL,
    os_version VARCHAR(50) NULL,
    status VARCHAR(20) DEFAULT 'active',     -- active | disabled
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);


CREATE TABLE push_notifications (
    id BIGSERIAL PRIMARY KEY,
    device_id BIGINT NOT NULL REFERENCES devices(id),
    message_id VARCHAR(200) NULL,                -- SNS MessageId
    title VARCHAR(200) NULL,
    body TEXT NULL,
    payload JSONB NULL,                          -- full JSON request body
    status VARCHAR(20) DEFAULT 'pending',        -- pending | sent | failed
    error_message TEXT NULL,
    created_at TIMESTAMP DEFAULT NOW()
);



CREATE TABLE notification_logs (
    id BIGSERIAL PRIMARY KEY,
    notification_id BIGINT NOT NULL REFERENCES push_notifications(id),
    sns_status VARCHAR(50) NULL,                 -- SUCCESS | FAILURE | DELIVERY | etc.
    reason TEXT NULL,
    raw_response JSONB NULL,
    created_at TIMESTAMP DEFAULT NOW()
);


CREATE TABLE `users` (
  id BIGSERIAL PRIMARY KEY,
  uuid CHAR(36) NOT NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(20) DEFAULT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT NOW()
  updated_at TIMESTAMP DEFAULT NOW() ON UPDATE NOW,
  PRIMARY KEY (id),
  UNIQUE KEY `uniq_user_uuid` (uuid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE `users_metadata` (
  id BIGSERIAL PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  meta_key VARCHAR(100) NOT NULL,
  meta_value TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_metadata_user` (`user_id`),
  CONSTRAINT `fk_metadata_user`
      FOREIGN KEY (`user_id`)
      REFERENCES `users` (`id`)
      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;