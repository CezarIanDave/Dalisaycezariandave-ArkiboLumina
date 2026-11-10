## My system: ArkiboLumina – Records Archive Boxes

**Developer:** Cezar Ian Dave Dalisay (BSIT-3B)

### The problem in my own words

The municipal records office stores many documents in different archive boxes, making it difficult for employees to find specific files. Sometimes, staff members do not know which box contains a particular document or where it is located on the shelves. It is also difficult to monitor old records and determine when they are ready for disposal. ArkiboLumina will help organize archived documents, make file searching easier, and track records that are due for disposal.

### Roles

| Role | What they can do |
| --- | --- |
| Records Officer | Manage boxes, files, and retention periods. Can add, view, edit, and delete records, search files, and monitor records due for disposal. |
| Office Staff | Search and view files belonging only to their assigned office and request the retrieval of records. |

### Resources (my database tables)

| Resource | Fields |
| --- | --- |
| Boxes | id, box_code, shelf_location, description, created_at |
| Files | id, title, year, office, box_id, retention_period_id, created_at |
| Retention Periods | id, record_type, retention_years, description, created_at |

### Key feature

The system allows users to search for a specific file and see the archive box and shelf location where it is stored. It also identifies files whose retention periods end during the current year to help the records officer monitor documents that may be ready for disposal. These operations must be checked in PHP to ensure users cannot bypass permissions or manipulate important records by changing the React frontend.

### Rules (who can do what)

- Only the Records Officer can add, view, edit, and delete boxes, files, and retention periods.
- Office Staff can only search and view files from their own assigned office.
- Office Staff can request the retrieval of archived files but cannot modify or delete records.
- Only authenticated users can access protected pages and API endpoints.
- PHP must check the user's role and office permissions before allowing access to records.
- The system must show the correct box and shelf location when a file is searched.
- Only the Records Officer can view the list of files whose retention periods end during the current year.