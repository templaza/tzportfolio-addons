# Changelog

## 1.1.0

**Implemented enhancements:**

- Compatible with TZ Portfolio 5 (Joomla 5 and 6)
- One view for the article page, the listings and the modules
- Without HikaShop the add-on shows a notice in the article form and nothing on the site, instead of an error
- A product that is out of stock shows "out of stock" in place of the button
- The names of the options no longer replace texts of Joomla and HikaShop

**Fixed bugs:**

- The id of the product was put into the SQL query as it was typed
- An unpublished product is no longer shown
- The stock text was wrong for products without a stock limit
- The bcmath extension of PHP is no longer needed
