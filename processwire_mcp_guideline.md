# ProcessWire MCP Server -- Complete Guideline (With References)

## 1. Overview

This document is a complete technical guideline to build a **Model
Context Protocol (MCP) Server** for **ProcessWire CMS** using the
php-mcp/server framework.

Official References: - ProcessWire API Variables Overview:
https://processwire.com/docs/start/variables/ - ProcessWire API
Reference: https://processwire.com/api/ref/

------------------------------------------------------------------------

## 2. System Requirements

-   PHP 8.1+
-   Composer
-   MySQL / MariaDB
-   Apache / Nginx
-   ProcessWire 3.x+
-   php-mcp/server (https://github.com/php-mcp/server)

------------------------------------------------------------------------

## 3. Bootstrap ProcessWire for MCP

``` php
require __DIR__ . '/site/index.php';
$wire = \ProcessWire\wire();
```

Reference: - https://processwire.com/docs/start/api-access/

------------------------------------------------------------------------

## 4. MCP Tool Groups With References

### \$page Tools

Reference: https://processwire.com/docs/start/variables/page/

-   get_current_page → https://processwire.com/api/ref/page/
-   get_page_parent → https://processwire.com/api/ref/page/parent/
-   get_page_children → https://processwire.com/api/ref/page/children/
-   get_page_template → https://processwire.com/api/ref/page/template/
-   get_page_fields → https://processwire.com/api/ref/page/get/
-   update_page_field → https://processwire.com/api/ref/page/save/

------------------------------------------------------------------------

### \$pages Tools

Reference: https://processwire.com/docs/start/variables/pages/

-   get_page_by_id → https://processwire.com/api/ref/pages/get/
-   get_page_by_path → https://processwire.com/api/ref/pages/get/
-   find_pages → https://processwire.com/api/ref/pages/find/
-   create_page → https://processwire.com/api/ref/pages/add/
-   update_page_fields → https://processwire.com/api/ref/pages/save/
-   delete_page → https://processwire.com/api/ref/pages/delete/
-   duplicate_page → https://processwire.com/api/ref/pages/clone/
-   move_page → https://processwire.com/api/ref/page/move/

------------------------------------------------------------------------

### \$input Tools

Reference: https://processwire.com/docs/start/variables/input/

-   get_query_param → https://processwire.com/api/ref/input/get/
-   get_post_param → https://processwire.com/api/ref/input/post/
-   get_cookie_param → https://processwire.com/api/ref/input/cookie/
-   get_url_segment → https://processwire.com/api/ref/input/urlsegment/
-   get_page_number → https://processwire.com/api/ref/input/pagenum/

------------------------------------------------------------------------

### \$sanitizer Tools

Reference: https://processwire.com/docs/start/variables/sanitizer/

-   sanitize_text → https://processwire.com/api/ref/sanitizer/text/
-   sanitize_int → https://processwire.com/api/ref/sanitizer/int/
-   sanitize_float → https://processwire.com/api/ref/sanitizer/float/
-   sanitize_email → https://processwire.com/api/ref/sanitizer/email/
-   sanitize_url → https://processwire.com/api/ref/sanitizer/url/
-   sanitize_boolean →
    https://processwire.com/api/ref/sanitizer/boolean/
-   sanitize_date → https://processwire.com/api/ref/sanitizer/date/

------------------------------------------------------------------------

### \$session Tools

Reference: https://processwire.com/docs/start/variables/session/

-   get_session_variable → https://processwire.com/api/ref/session/get/
-   set_session_variable → https://processwire.com/api/ref/session/set/
-   remove_session_variable →
    https://processwire.com/api/ref/session/remove/
-   login_user → https://processwire.com/api/ref/session/login/
-   logout_user → https://processwire.com/api/ref/session/logout/
-   is_user_logged_in → https://processwire.com/api/ref/session/login/
-   redirect_to → https://processwire.com/api/ref/session/redirect/

------------------------------------------------------------------------

### \$fields Tools

Reference: https://processwire.com/docs/start/variables/fields/

-   list_fields → https://processwire.com/api/ref/fields/
-   get_field → https://processwire.com/api/ref/fields/get/
-   create_field → https://processwire.com/api/ref/fields/save/
-   update_field → https://processwire.com/api/ref/fields/save/
-   delete_field → https://processwire.com/api/ref/fields/delete/
-   clone_field → https://processwire.com/api/ref/fields/clone/

------------------------------------------------------------------------

### \$user Tools

Reference: https://processwire.com/docs/start/variables/user/

-   get_current_user → https://processwire.com/api/ref/user/
-   list_users → https://processwire.com/api/ref/users/
-   create_user → https://processwire.com/api/ref/users/add/
-   update_user_fields → https://processwire.com/api/ref/user/save/
-   change_user_password → https://processwire.com/api/ref/user/pass/
-   delete_user → https://processwire.com/api/ref/users/delete/
-   add_role_to_user → https://processwire.com/api/ref/user/addrole/
-   remove_role_from_user →
    https://processwire.com/api/ref/user/removerole/

------------------------------------------------------------------------

### \$log Tools

Reference: https://processwire.com/docs/start/variables/log/

-   list_logs → https://processwire.com/api/ref/wire-log/getlogs/
-   get_log_entries →
    https://processwire.com/api/ref/wire-log/getentries/
-   save_log_entry → https://processwire.com/api/ref/wire-log/save/
-   log_error → https://processwire.com/api/ref/wire-log/error/
-   log_warning → https://processwire.com/api/ref/wire-log/warning/
-   delete_log → https://processwire.com/api/ref/wire-log/delete/
-   prune_log → https://processwire.com/api/ref/wire-log/prune/

------------------------------------------------------------------------

### \$templates Tools

Reference: https://processwire.com/docs/start/variables/templates/

-   list_templates → https://processwire.com/api/ref/templates/
-   get_template → https://processwire.com/api/ref/templates/get/
-   create_template → https://processwire.com/api/ref/templates/save/
-   update_template → https://processwire.com/api/ref/template/save/
-   delete_template → https://processwire.com/api/ref/templates/delete/
-   add_fields_to_template →
    https://processwire.com/api/ref/fieldgroup/add/
-   remove_field_from_template →
    https://processwire.com/api/ref/fieldgroup/remove/

------------------------------------------------------------------------

### \$config Tools

Reference: https://processwire.com/docs/start/variables/config/

-   get_config_value → https://processwire.com/api/ref/config/
-   set_config_value → https://processwire.com/api/ref/config/
-   get_config_urls → https://processwire.com/api/ref/config/urls/
-   get_config_paths → https://processwire.com/api/ref/config/paths/
-   get_http_hosts → https://processwire.com/api/ref/config/httphosts/
-   get_config_version → https://processwire.com/api/ref/config/version/

------------------------------------------------------------------------

© 2025 ProcessWire MCP Server Guideline
