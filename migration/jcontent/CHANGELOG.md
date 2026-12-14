# Changelog

## 1.1.0

**Implemented enhancements:**

- Compatible with TZ Portfolio 5 (Joomla 5 and 6): namespaced add-on that writes to the tables of TZ Portfolio 5
- The migration page works without jQuery, shows what is left, and stops by itself when an article cannot be migrated in place of asking again for ever
- A Joomla category or tag that was migrated before is found through the history, also after it was renamed
- The history shows the titles on both sides, with a link to the item of TZ Portfolio

**Fixed bugs:**

- Tags of other Joomla items (contacts, categories…) with the same id as an article were copied to the article
- An article without tags stopped the migration with a database error
- A duplicate alias got a number only once, and the title was changed too: the alias now gets the first free number and the title stays
- Empty dates of Joomla 4 and later (NULL) are accepted
- The requests check the permissions of the user (manage and create for a migration, manage and delete for a purge), and the filters reach the queries as bound numbers
- An article that fails half way is removed again, so nothing half migrated stays

**Removed:**

- The layout for the old table structure without `addon_id`, and the code that changed the history table at run time

## 1.0.1

- Fix the error "jquery is not defined" of the migrate form
- Optimize some code
