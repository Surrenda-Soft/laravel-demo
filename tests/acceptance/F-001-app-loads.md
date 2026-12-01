---
{
  "id": "F-001",
  "title": "App loads",
  "status": "ready",
  "userStory": "As a user, I want the home page to load showing the project brand, so that I know I am in the correct application.",
  "criteria": [
    {
      "id": "1.1",
      "text": "Given the app is started, when the user opens the home page, then they see the project name / brand.",
      "tests": ["tests/unit/f-001-1-1.test.js"]
    },
    {
      "id": "1.2",
      "text": "Given the test suite runs, when smoke tests execute, then they pass.",
      "tests": ["tests/unit/smoke.test.js"]
    }
  ]
}
---

# F-001 — App loads

**User story:** As a user, I want the home page to load showing the project brand, so that I know I am in the correct application.

This file is the UAT specification. Linked unit tests prove the ACs. Implement code only to make those tests pass.

## BDD sketch

### 1.1
- **Given** the app is started
- **When** the user opens the home page
- **Then** they see the project name / brand

### 1.2
- **Given** the test suite runs
- **When** smoke tests execute
- **Then** they pass
