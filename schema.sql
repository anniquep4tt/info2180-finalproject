

CREATE DATABASE IF NOT EXISTS dolphin_crm;

USE dolphin_crm;


-- 1. USERS TABLE
CREATE TABLE Users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    role VARCHAR(20) NOT NULL DEFAULT 'Member',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- 2. CONTACTS TABLE
CREATE TABLE Contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(20) NOT NULL,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    telephone VARCHAR(30),
    company VARCHAR(150),
    `type` VARCHAR(30) NOT NULL,
    assigned_to INT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_contacts_assigned_to
        FOREIGN KEY (assigned_to) REFERENCES Users(id),

    CONSTRAINT fk_contacts_created_by
        FOREIGN KEY (created_by) REFERENCES Users(id)
) ENGINE=InnoDB;


-- 3. NOTES TABLE
CREATE TABLE Notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contact_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notes_contact
        FOREIGN KEY (contact_id) REFERENCES Contacts(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_notes_created_by
        FOREIGN KEY (created_by) REFERENCES Users(id)
) ENGINE=InnoDB;


INSERT INTO Users (
    firstname,
    lastname,
    password,
    email,
    role
)
VALUES (
    'Admin',
    'User',
    '$2y$12$llB1LgTS5DmRE5UISaInB.89nZk1kYno1zb5bWiv0MroEbbX/07QK',
    'admin@project2.com',
    'Admin'
);
