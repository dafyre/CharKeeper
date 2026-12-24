# CharKeeper

A web app for keeping track of fifth edition D&D characters. Plain PHP, HTML, CSS and JavaScript with a MySQL database: no frameworks, no build step and nothing to install with Composer or npm.

- **Accounts.** Each person signs in and sees only their own characters.
- **Character sheet.** Type in ability scores, level and proficiencies. Modifiers, saves, skills, initiative, passive Perception, attack bonuses and spell save DC are worked out for you.
- **Play controls.** Damage, healing, temporary hit points, hit dice, death saves, spell slots, coins and long rests, all from the sheet.
- **Everything else.** Attacks, spells, inventory, features and notes.

## Set up

You need PHP 8.1 or newer with the `pdo_mysql` and `mbstring` extensions, and MySQL 8 or MariaDB.

1. Create a database and a user for it. In the `mysql` client:

   ```sql
   CREATE DATABASE charkeeper CHARACTER SET utf8mb4;
   CREATE USER 'charkeeper'@'localhost' IDENTIFIED BY 'change-me';
   GRANT ALL ON charkeeper.* TO 'charkeeper'@'localhost';
   ```

2. Load the tables:

   ```sh
   mysql -u charkeeper -p charkeeper < sql/schema.sql
   ```

3. Copy `config.example.php` to `config.php` and put your database password in it.

4. Start it on your own computer:

   ```sh
   php -S localhost:8000 -t public
   ```

   Open http://localhost:8000 and create an account.

### On a web server

Point the site's document root at the `public` folder, not at the project folder, so `config.php` and the source can't be requested. Use HTTPS. Once you have an account, set `allow_registration` to `false` in `config.php` if nobody else should sign up.

### Forgotten password

```sh
php bin/set-password.php your-username
```

## Rules it follows

A long rest restores all hit dice, as in the 2024 rules. If you play by the 2014 rules, where you get back only half, skip the Long rest button: heal, then use "Restore one" for each hit die and tap the spell slots you regain. A character has one class, so for a multiclass character enter the total level and set the hit die and spell slots yourself.

## Layout

| Folder | What's in it |
| --- | --- |
| `public/` | Pages, CSS and JavaScript. The only folder the web server should see. |
| `src/` | Database, sign-in, game rules and page templates. |
| `sql/` | The database tables. |
| `bin/` | Command-line tools. |
| `tests/` | Checks for the game rules: `php tests/run.php` |
