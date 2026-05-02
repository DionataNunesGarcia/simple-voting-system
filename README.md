# Simple Voting System (Drupal 11)

A voting system developed in Drupal 11, designed with a _Headless-like_ architecture to be consumed via API. The project features a custom backend module (`voting_system`) for secure entity management and vote validations, paired with a modern frontend theme (`voting_theme`) built purely with Vanilla JavaScript and **Tailwind CSS**.

---

## 🛠 How to Run the Project

### Prerequisites

- [Lando](https://lando.dev/) installed and configured on your machine.
- Docker running.

### Step-by-Step

1. **Start the environment:**
   At the root of the project, start the Lando containers:

   ```bash
   lando start
   ```

2. **Install dependencies:**
   If they haven't been downloaded yet, run:

   ```bash
   lando composer install
   ```

3. **Import the complete project (database + files):**
   If you have the `assets/files.zip` file with the full project dump:

   ```bash
   unzip -o assets/files.zip -d web/sites/default/
   lando db-import assets/db/dump.sql
   lando drush cr
   ```

   This will extract the `files/` folder to `web/sites/default/files/` (Drupal's file directory) and import the database.

   **Or import only the database (if you already have the project files):**

   ```bash
   lando db-import assets/db/dump.sql
   ```

4. **Update the database and clear caches:**
   Ensure all configurations are up to date:

   ```bash
   lando drush updb -y
   lando drush cr
   ```

5. **Access the Environments:**
   - **Voting Frontend:** [https://simple-voting-system.lndo.site/vote](https://simple-voting-system.lndo.site/vote)
   - **Administrative Panel:** [https://simple-voting-system.lndo.site/user/login](https://simple-voting-system.lndo.site/user/login) (Questions and Options Management)

---

## 🔌 Module API (`voting_system`)

The application provides open endpoints for querying and dynamically inserting votes using JSON. All requests respect the application's status policies and configurations.

### 1. List Active Questions

- **URL:** `/api/voting/questions`
- **Method:** `GET`
- **Description:** Returns the list of all available and active questions in the system.

### 2. Question Details

- **URL:** `/api/voting/questions/{questionId}`
- **Method:** `GET`
- **Description:** Returns the full data of a specific question, including all its voting options (title, description, image). The endpoint also returns a boolean flag `has_voted` indicating whether the current session/user has already registered a vote for that question.

### 3. Register a Vote

- **URL:** `/api/voting/vote`
- **Method:** `POST`
- **Required Headers:** `Content-Type: application/json`
- **Payload (Body):**
  ```json
  {
    "question_id": 5,
    "option_id": 9
  }
  ```
- **Description:** Computes a vote for an option of a specific question.
- **Failure Validations:**
  - `400 Bad Request` — If the payload is invalid.
  - `409 Conflict` — If the user/IP has already voted on this question.
  - `403 Forbidden` — If the voting system is disabled in the global configuration (`voting_system.settings`).

### 4. Fetch Results

- **URL:** `/api/voting/results/{questionId}`
- **Method:** `GET`
- **Description:** Returns the total raw votes for each option of a question.
- **Failure Validations:**
  - `403 Forbidden` — If the administrator has configured the specific question to hide results (`show_results = 0`).

---

## 🚀 Postman Collection

To facilitate practical testing and understanding of the API, we provide an official Postman collection pre-configured with the project's variables and endpoints.

📁 **File location:**
`assets/postman/Voting System API.postman_collection.json`

**How to import:**

1. Open the [Postman](https://www.postman.com/) application.
2. In the top left menu, click **Import**.
3. Drag and drop the json file located in the path above, or browse for it via the file explorer.
4. You will have a new folder named `Voting System API` with all `GET` and `POST` requests configured against the base url `https://simple-voting-system.lndo.site/`.

---

## 🧪 Running Tests

```bash
lando phpunit web/modules/custom/voting_system/tests
```
