# Quick Reference: new.html Form Field Mappings

## Data Model Properties (companyFormationData)
```javascript
formationState: "Wyoming"              // Hidden + Visible (select)
entityType: ""                         // Hidden + Radio buttons
companyName: ""                        // Text input
businessEnding: "Prefer No Ending"     // Select dropdown
firstName: ""                          // Text input
lastName: ""                           // Text input
email: ""                              // Email input
password: ""                           // Password input (shown only if !isLoggedIn)
phone: ""                              // Tel input
address: ""                            // Text input (name: streetAddress)
unit: ""                               // Text input (name: unitApartment)
city: ""                               // Text input
country: ""                            // Select dropdown
postalCode: ""                         // Text input
partnerCode: ""                        // Text input
selectedCountry: "US"                  // Country for phone dial code
isLoggedIn: false                      // Boolean (set by init())
```

## Form Submission

**Endpoint**: `POST /backend/submit-llc.php`

**Headers**: 
- `X-Requested-With: XMLHttpRequest`
- `Content-Type: application/x-www-form-urlencoded` (FormData)

**Body Data Sent**:
```
csrf_token
formationState
entityType  
password (hidden input)
companyName
businessEnding
firstName
lastName
email
phone
streetAddress
unitApartment
city
country
postalCode
partnerCode
```

## Success Response
```json
{
  "success": true,
  "message": "Your company formation application has been submitted successfully!",
  "redirect": "user/dashboard.html" or "login.html?registered=true&type=company"
}
```

## Error Response
```json
{
  "success": false,
  "error": "Error message here"
}
```

## Validation Rules

### Client-Side (new.html)
- All required fields: entityType, companyName, firstName, lastName, email, phone, country, address, city
- New users only: password (min 8 chars)
- Submit button disabled if any required field missing or password invalid

### Server-Side (backend/submit-llc.php)
- Required: entityType, companyName, firstName, lastName, email
- Password validation (new users): min 8 characters
- Email uniqueness: checks if account exists (new users only)
- Sanitizes all inputs
- Prepared statements prevent SQL injection

## User Journey

### Logged-In User Flow
1. Load form
2. Form calls `backend/user_session_check.php`
3. Session data found → auto-populate firstName, lastName, email, phone
4. User fills remaining fields
5. Submit button enables when all required fields complete
6. Form sends to `backend/submit-llc.php`
7. Backend finds user via `$_SESSION['user_id']`
8. Application saved with status='pending'
9. Redirect to `user/dashboard.html`

### New User Flow
1. Load form
2. Form calls `backend/user_session_check.php`
3. No session data → show empty form + password field
4. User fills all fields including password
5. Submit button enables when all required fields + password valid
6. Form sends to `backend/submit-llc.php`
7. Backend checks email uniqueness
8. If new: Create user account with auto-generated username + wallet ID
9. Password hashed with PASSWORD_BCRYPT
10. Application saved with status='pending'
11. Redirect to `login.html?registered=true&type=company`
12. User logs in with email and new password
13. User dashboard shows application

## Admin Viewing

### For Pending Applications
- Admins visit `admin/dashboard.html`
- Dashboard uses `backend/llc-management-api.php?action=get_pending_llcs`
- Shows all fields from llc_applications table
- Can approve/reject with notes
- Sends email to user

### For User's Applications
- User visits `user/dashboard.html`
- Dashboard uses `backend/get_user_llcs.php`
- Shows user's own applications in order
- Displays status and admin notes

## File Locations

```
/new.html                              Form file (modified)
/backend/submit-llc.php               Form submission handler
/backend/user_session_check.php        Check if user logged in
/backend/get_user_llcs.php            Fetch user's applications
/backend/llc-management-api.php       Admin management API
/backend/create_llc_table.php          Create llc_applications table
/user/dashboard.html                  User dashboard
/admin/dashboard.html                 Admin dashboard
/NEW_FORM_IMPLEMENTATION.md           Full documentation
```
