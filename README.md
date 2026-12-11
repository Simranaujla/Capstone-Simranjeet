# Employee Time Tracking System
A web based Employee Time Tracking System developed as a Software Development Capstone Project.
The system is designed to allow employees to track their working hours and provide employers with tools to manage employee information and time records.
# Technologies Used
PHP
MySQL
HTML
CSS
Javascript
MAMP PHPUnit Cypress Github


# Milestone 1- Authentication Module
Milestone 1 focused on user authentication, account validation, role-based access, and authentication testing.

# Features Completed
User registration
Required field validation
Strong password validation
Password hashing
Duplicate email validation
10-digit phone number validation
Login using email or phone number
Invalid login handling
Employee and Employer role-based access
Session management
User logout
Session timeout
Account lockout after repeated failed login attempts

# Testing Completed 
# PHPUnit

Authentication unit tests were implemented using PHPUnit.

Tests include:

Password hashing and verification
Valid password verification
Invalid password rejection

All PHPUnit authentication tests are passing.

# Cypress

End-to-end login testing was implemented using Cypress.

Completed test cases:

TC-F1: Valid Login
TC-F2: Invalid Login

Both Cypress tests are passing.

# Manual Testing

Manual Testing was completed for:

Valid registration 
Requirerd and password validation 
Duplicate email vallidation
Valid and invalid phone number registration 
Login using email
Login using phone number
Invalid password handling
Employee role access 
Employee role restrications 
Logout and session protection
Account lockout

# Security impplemented 

Password hashing 
Prepared SQL statements
Role-based access control
Session protection
Session timeout
Account lockout after repeated failed login attempts

# Current Project Status

# Milestone 1: Complete

Authentication functionality and Milestone 1 testing have been completed successfully.

Further development will continue according to the capstone project milestones.




# Milestone 2 - Core Functionality and Testing

Milestone 2 focused on implementing and testing the core functionality of the Employee Time Tracking System, including employee time tracking, profile management, employer record management, and application testin

# Features Completed

# Employee Time Tracking
Employees can punch in and punch out.
The system records punch-in and punch-out times.
Working hours are calculated automatically.
Employees can view their time tracking history.
Duplicate punch-ins are prevented.
The system checks for existing open time records.

# Employee Profile Management
Employees can view their profile information.
Employees can update their name, email, and phone number.
Input validation is implemented for profile updates.
Empty or invalid profile updates are prevented.

# Employer Record Management
Employers can view employee time records.
Employers can approve or reject submitted time records.
Time records display employee names, dates, punch-in times, punch-out times, total hours, and approval status.
Employee filtering is available for reviewing records.


# Announcements
Employers can create announcements.
Employees can view announcements.
Announcements display the title, message, and posting information.

# Testing Completed

# PHPUnit
PHPUnit tests were implemented for database connectivity, time tracking, and login functionality.

Tests include:

Database connection testing.
Time tracking functionality testing.
Login functionality testing.

All implemented PHPUnit tests are passing


# Cypress
End-to-end testing was performed using Cypress.

Completed testing includes:

Employee login.
Employee profile functionality.
Employee time tracking functionality.

All implemented Cypress tests are passing.

# Postman
Postman was used to test implemented API functionality.

API requests and responses were tested.
Implemented API test cases passed.

# Manual Testing

# Manual testing was performed for:
Employee punch-in and punch-out.
Automatic working-hours calculation.
Employee time record history.
Profile information updates and validation.
Employer time record management.
Time record approval and rejection.
Announcement creation and viewing.


# Security and Validation
Session-based authentication.
Role-based access for employees and employers.
Prepared SQL statements for database operations.
Input validation for user information.
Prevention of duplicate punch-ins.
Validation of time tracking operations.

# Deployment Progress

The application has been deployed using Render.
PHP application deployed using Docker.
MySQL database configured on Render.
Database tables imported successfully.
Employer and Employee roles configured.
Live employee registration tested successfully.
Live employee login tested successfully.
Live punch-in and punch-out tested successfully.
Working-hours calculation and time record display verified.


# Current Project Status

# Milestone 2: Complete

Core employee and employer functionality implemented, with PHPUnit, Cypress, Postman, and manual testing completed for the implemented features.

# Deployment: In Progress

The application is live on Render. Employee functionality has been verified, and further deployment testing is planned for employer functionality and other features





# Milestone 3 - Implementation and Testing

# Completed Features
Employers can create and post announcements.
Employees can view announcements.
Announcements creation is restircted to employers
Announcement fields are validated before submission
Emplooyers can search work records by employee name.
Work records can be filterred by date range.
Worok records can be sorted by date and total hours in ascending or descending.

# Automated Testing results

# Testing tools
Postman/Newman
PHPUnit
Cypress Announcement Tests

# PHPUnit Testing
The PHPUnit tests check databse connectivity, login functionality, time tracking, announcements storage and record sorting

# Cypress Testing
The announcement tests verify that employers can post announcements, empty fields are rejected and employees can view announcements without having access to the creation form.

# Testing notes
PHPUnit tests were executed using PHP. Test account credentials are stored locally in the Cypress environment configuration file and are excluded from verison control.

The employee announcement viewing test uses the announcement created during the employer test. The announcement storage and sorting tests interact with the MySQL database.

## Milestone 4 – Final Development, Security, Testing and Deployment

## Milestone 4: Security, Final Testing and Deployment

Milestone 4 focused on completing the remaining features, improving system security, accessibility, error handling and final application testing.

### Features Completed

Daily and weekly working hours summaries.
Employer creation and editing of employee accounts.
Employee account deactivation and reactivation.
Employer editing of employee time records.
Automatic recalculation of working hours.
Employee search by name or email.
Password change functionality.
Email based password recovery.
Login page redirection from the main website URL.

### Security Improvements

Account lockout after five unsuccessful login attempts.
Account lockout period of 15 minutes.
Automatic session timeout after 20 minutes of inactivity.
CSRF protection for form submissions.
Secure session cookies.
Security headers.
SQL injection protection using prepared statements.
Cross Site Scripting (XSS) protection using output escaping.
Password reset tokens with expiration and single use validation.
Session protection for deactivated accounts.
Multi-factor authentication (MFA) was removed from the project requirements with instructor approval.

### Accessibility Improvements

Improved colour contrast and readability.
Added descriptive form labels.
Improved keyboard navigation.
Used text and colours to display account and record statuses.
Responsive design for desktop and mobile devices.
Confirmation prompts before important actions.

### Error Handling

Server side error logging.
Database exception handling.
User friendly error and success messages.
Improved input validation.
Prevention of internal database errors being displayed to users.

### Testing Completed

#### PHP Syntax Testing

All 24 PHP files passed syntax testing.

#### Cypress ntegration Testing

User registration and authentication.
Employee punch in and punch out.
Employer approval of time records.
Time record editing and hours recalculation.
Employee account deactivation and reactivation.
Announcement creation and viewing.
Profile updates and phone number login.
Password change functionality.
All eight integration tests passed successfully.
After implementing security improvements, all eight integration tests were executed again and passed.

#### Postman and Newman Testing

Initial regression testing resulted in 17 out of 45 successful assertions.
After updating the regression tests, all 45 assertions passed successfully.
Final success rate: 100%.

#### OWASP ZAP Testing

The initial security scan reported 14 alerts.
The final security scan reported 10 alerts.
Security alerts were reduced by 28.6%.
The remaining security findings require further investigation.

#### Performance Testing

Performance testing was completed using ApacheBench.
Total requests: 425
Reported failed requests: 0
Testing was performed locally on the login page.

#### Accessibility Testing

Safari accessibility audit.
Keyboard navigation testing.
Form labels and colour contrast testing.
Google Lighthouse accessibility testing was performed on the deployed login page.
Initial accessibility score: 97/100.
Final accessibility score: 100/100.
Semantic HTML and form label improvements were implemented to address the identified accessibility issues.

#### Manual Testing

Account lockout.
Form validation.
Error and success messages.
Employee and employer functionality.

### Deployment

The application was deployed using Render, Docker, Apache and MySQL.
All nine live deployment tests passed.
Production database connectivity was verified.
Brevo was configured for password recovery emails.
Sensitive credentials are managed using environment variables.

Live Website:

https://employee-time-tracking-kas3.onrender.com

Health Check:

https://employee-time-tracking-kas3.onrender.com/api/health.php

### Known Limitations

Remaining OWASP ZAP security alerts require further investigation.
Newman regression tests require further updates.
Production password recovery email delivery requires verification.
Dedicated error logging unit tests remain pending.
Performance testing was limited to the local login page.
Detailed Lighthouse results remain unverified.
Long term website availability has not been verified.
Free hosting may experience startup delays after inactivity.

### Current Project Status

Milestone 1: Completed
Milestone 2: Completed
Milestone 3: Completed
Milestone 4: Main development and deployment completed.

The main functionality of the Employee Time Tracking System has been implemented and deployed. 