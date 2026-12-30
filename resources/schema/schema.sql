--
-- CREATE FUNCTION update_last_modified
--
CREATE OR REPLACE FUNCTION update_last_modified() RETURNS trigger AS $$
BEGIN
    NEW.last_modifed = current_timestamp;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

--
-- TABLE Categories
-- (used as foreign key in items table)
--
CREATE TABLE categories (
    category_id serial PRIMARY KEY,
    category varchar(50) NOT NULL default '' UNIQUE
);

INSERT INTO 
    categories(category)
VALUES 
    ('Books'),
    ('Music'),
    ('Vieo Games'),
    ('Clothing'),
    ('Movies DVD'),
    ('Hobbies'),
    ('Household'),
    ('Electronics'),
    ('Ornaments/Figurines'),
    ('Automotive'),
    ('Toys'),
    ('Jewellery'),
    ('Computer'),
    ('Games'),
    ('Tools');

--
-- Table users
-- (used as foreign keys in table items, memberships, allocs, events, messages, shoppers, subscriptions)
--
CREATE TABLE users (
    user_id serial PRIMARY KEY,
    username varchar(50) NOT NULL UNIQUE,
    password varchar(100) NOT NULL,
    fullname varchar(100) NOT NULL DEFAULT '',
    email varchar(255) NOT NULL DEFAULT '',
    approved boolean NOT NULL DEFAULT false,
    admin boolean NOT NULL DEFAULT false,
    need_password_change boolean NOT NULL DEFAULT false,
);

CREATE TRIGGER user_modified_update
    BEFORE UPDATE ON users
    FOR EACH ROW
    EXECUTE PROCEDURE update_last_modified();

INSERT INTO 
    users(username, password, approved, admin, comment)
VALUES
    ('admin', '$argon2id$v=19$m=4096,t=3,p=1$b29waTBJZWo$7GkhwtPfs+efGLMgjAHUDfJopFJWya34556jnVeg/us', true, true, 'Default admin account. Please change the password');

--
-- Table families
-- (used as foreign key in memberships table)
--
CREATE TABLE families (
    family_id serial PRIMARY KEY,
    family_name varchar(50) NOT NULL UNIQUE
);

--
-- Table memberships
--
CREATE TABLE memberships (
    user_id integer NOT NULL REFERENCES users ON DELETE CASCADE,
    family_id integer NOT NULL REFERENCES families ON DELETE RESTRICT,
    approved boolean NOT NULL DEFAULT false,
    PRIMARY KEY (user_id, family_id)
);

--
-- TABLE items
-- (used as foreign key in allocs)
--
CREATE TABLE items (
    item_id uuid DEFAULT uuidv4() PRIMARY KEY,
    user_id integer NOT NULL REFERENCES users ON DELETE CASCADE,
    create_user_id integer NOT NULL REFERENCES users ON DELETE CASCADE,
    category_id integer NOT NULL REFERENCES categories ON DELETE RESTRICT,
    description varchar(255) NOT NULL DEFAULT '',
    price numeric,
    store varchar(255) NOT NULL DEFAULT '',
    url varchar(255) NOT NULL DEFAULT '',
    comment text,
    image_filename varchar(255),
    last_modified timestamp NOT NULL DEFAULT current_timestamp
);

CREATE TRIGGER item_modified_update
    BEFORE UPDATE ON items
    FOR EACH ROW
    EXECUTE PROCEDURE update_last_modified();

--
-- TABLE allocs
-- 
CREATE TABLE allocs (
    item_id uuid NOT NULL REFERENCES items ON DELETE CASCADE,
    user_id integer NOT NULL REFERENCES users ON DELETE CASCADE,
    bought boolean NOT NULL DEFAULT false,
    PRIMARY KEY (item_id, user_id)
);

--
-- TABLE events
--
CREATE TABLE events (
    event_id serial PRIMARY KEY,
    user_id integer REFERENCES users ON DELETE CASCADE,
    description varchar(255) NOT NULL DEFAULT '',
    event_date date,
    recurring boolean NOT NULL DEFAULT true,
    UNIQUE (user_id, description)
);

INSERT INTO
    events(description, event_date, recurring)
VALUES
    ('Christmas', '0001-12-25', true);

--
-- TABLE shoppers
--
CREATE TABLE shoppers (
    user_id integer REFERENCES users ON DELETE CASCADE,
    shop_user_id integer REFERENCES users(user_id) ON DELETE CASCADE,
    pending boolean NOT NULL DEFAULT false,
    PRIMARY KEY (user_id, shop_user_id)
);

--
-- TABLE subscriptions
--
CREATE TABLE subscriptions (
    publisher_id integer REFERENCES users(user_id) ON DELETE CASCADE,
    subscriber_id integer REFERENCES users(user_id) ON DELETE CASCADE,
    last_notified timestamp NOT NULL DEFAULT current_timestamp,
    PRIMARY KEY (publisher_id, subscriber_id)
);
