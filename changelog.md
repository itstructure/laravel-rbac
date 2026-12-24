### CHANGE LOG:

**3.1.3 December 24, 2026:**
- README: add a link to Laravel Media File Uploader.

**3.1.2 December 1, 2026:**
- LICENSE: copyright years 2018-2026.

**3.1.1 November 30, 2026:**
- Scrutinizer: update the checksum of the Composer installer (Composer changed the installer).

**3.1.0 November 28, 2026:**
- Fix record gates `view-record`, `update-record`, `delete-record` (wrong operator precedence): a user with the permission was not allowed to work with a record of another author, and a call without a record made an error.
- Fix security: if the application did not publish the config, the RBAC routes were left without `can:administrate` middleware (the config was merged too late). Now the config is merged in `register()`.
- Fix security (XSS): a user name was displayed without escaping in the users list. **Note!** If you published views, publish them again: `php artisan rbac:publish --only=views --force`.
- Fix security: updating user roles filled any user attributes from the request (name, email, password). Now only roles are changed.
- Fix: the protection "an admin can not take away his only admin role" worked only in the form. Now it is checked on the server too.
- Fix: role and permission update did not check unique values right (`Rule::unique()->where('id', '<>', $id)`), and on PostgreSQL it made an error. Now `Rule::unique()->ignore($id)` is used.
- Fix: the `user_role` migration does not need `doctrine/dbal` package anymore (it was needed in Laravel 8, 9, 10, but was not in dependencies). The primary key type of the users table is taken by a plain SQL query to the database schema. So also an `enum` column in the users table does not break the migration, and it works on PostgreSQL and on MySQL with `int` primary key in Laravel 11+ (there Laravel returns database specific type names `int8`, `int4`, `int`).
- Fix: `php artisan config:cache` did not work, because the default `memberNameAttributeKey` was a callback. Now it is `'name'`. A string can be a column or a model accessor now. **Note!** If you published the config and use `config:cache`, change a callback to a string.
- Fix: not existing role or permission identifiers made an error 500, now they are a validation error.
- Fix: `php artisan rbac:admin` failed, if the user already had the admin role.
- Add Bootstrap 5 support. Bootstrap 4 is supported as before: form views have classes for both versions (`form-group mb-3`, `form-label`). jQuery is not needed.
- Require `itstructure/laravel-grid-view` `^1.3.1` (escaping of output, filters and sorting only by grid columns, Bootstrap 5 support).
- Add tests (PHPUnit + Orchestra Testbench) for all supported PHP and Laravel versions, on SQLite, PostgreSQL and MySQL.
- Add GitHub Actions workflow to run tests and a tests badge to README.
- Add `.gitattributes` to exclude tests from the package archive.
- Add "Tests" section to README and description of the record gates.

**3.0.20 June 20, 2026:**
- Solve issue for php 8.4+ when implicitly marking parameter as nullable is deprecated.

**3.0.19 June 14, 2026:**
- Add Laravel 13 support.

**3.0.18 February 28, 2025:**
- Describe `User` model tuning.

**3.0.17 February 28, 2025:**
- Fix grid view composer dependency. Fix README.

**3.0.16 February 26, 2025:**
- Add Laravel 12 support.

**3.0.15 July 15, 2024:**
- Fix README and dependency on grid view package to `^1.1.4`.

**3.0.14 July 14, 2024:**
- Small text fix.

**3.0.13 July 14, 2024:**
- Small fix for describing text in Commands classes.

**3.0.12 March 20, 2024:**
- Add support for Laravel 11.

**3.0.11 February 04, 2024:**
- Change dependence on Laravel Grid View.

**3.0.10 February 04, 2024:**
- Update copyright year and Readme.
- Require Laravel Grid View ~1.1.0.

**3.0.9 March 24, 2023:**
- Improve code. Add base Controller.

**3.0.8 February 18, 2023:**
- Add support for Laravel 10.

**3.0.7 January 24, 2023:**
- Update copyright year and Readme.

**3.0.6 March 22, 2022:**
- Recommendation about AdminLTE layout installation.

**3.0.5 March 6, 2022:**
- Add support for Laravel 9.
- Add view examples.

**3.0.4 January 10, 2022:**
- Readme fixes. Copyright year.

**3.0.3 April 22, 2021:**
- Update requirement of **grid view** package to ~1.0.7.

**3.0.2 April 22, 2021:**
- Update requirement of **grid view** package to ~1.0.6.
- Add scrutinizer build option.

**3.0.1 February 23, 2021:**
- Upgrade copyright year.

**3.0.0 September 10, 2020:**
- Set compatibility for Laravel 8.

**2.0.1 September 9, 2020:**
- Add comments for 2.x version, which is for Laravel 6 or 7.

**2.0.0 July 12, 2020:**
- Total package reconstruction.

**1.1.1 August 11, 2018:**
- Code fixes according with the PSR standards.

**1.1.0 July 23, 2018:**
- Modify delete items
- Protect self user delete
- Protect role assign

**1.0.0 July 22, 2018:**
- Create package, which provides management with the next data:
    - Roles
    - Permissions
    - Assign roles for users
- Created documentation.
