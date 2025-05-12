CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    role ENUM('admin', 'operator') DEFAULT 'operator',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE agents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(64) UNIQUE,
    hostname VARCHAR(255),
    os VARCHAR(128),
    ip_address VARCHAR(64),
    mac_address VARCHAR(64),
    architecture VARCHAR(32),
    kernel_version VARCHAR(128),
    agent_version VARCHAR(32),
    country VARCHAR(64),
    city VARCHAR(64),
    last_seen_at DATETIME,
    first_seen_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'offline', 'disabled') DEFAULT 'active',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE commands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT,
    command_text TEXT,
    command_type ENUM('shell', 'download', 'upload', 'screenshot', 'custom') DEFAULT 'shell',
    status ENUM('pending', 'executed', 'error', 'timeout') DEFAULT 'pending',
    issued_by INT, -- user id from `users` table
    issued_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    executed_at DATETIME,
    error_message TEXT,
    output TEXT,
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT,
    filename VARCHAR(255),
    file_path VARCHAR(255),
    direction ENUM('upload', 'download'),
    status ENUM('queued', 'in_progress', 'completed', 'failed'),
    size BIGINT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE
);


CREATE TABLE logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT,
    user_id INT,
    event_type ENUM('checkin', 'command_sent', 'command_result', 'file_transfer', 'agent_registered'),
    message TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE agent_metadata (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT,
    key VARCHAR(64),
    value TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE
);
