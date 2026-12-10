
 // Milestone 4 - Integration Testing
const base = 'http://localhost:8888/capstone-Simranaujla/pages/'
const password = 'M4Test@12345'
const newPassword = 'M4Updated@12345'

let employer

// Open an application page
function visit(page) {
    cy.visit(base + page + '.php')
}

// Login using the provided credentials
function login(email, pass, role) {
    cy.clearCookies()
    visit('login')

    cy.get('[name="email"]').type(email)
    cy.get('[name="password"]').type(pass, { log: false })
    cy.get('button[type="submit"]').click()

    cy.url().should('include', 'dashboard.php')
    cy.contains(role + ' Dashboard').should('be.visible')
}

// Generate a unique test employee
function employee() {
    const id = Date.now() + '-' + Cypress._.random(1000, 9999)

    return {
        name: 'Integration Employee ' + id
            .replace(/\d/g, d => String.fromCharCode(65 + Number(d)))
            .replace('-', ' '),
        email: 'm4-' + id + '@example.com',
        phone: '555' + Cypress._.random(1000000, 9999999)
    }
}

// Register a test employee
function register(user) {
    cy.clearCookies()
    visit('register')

    cy.get('#full_name').type(user.name)
    cy.get('#email').type(user.email)
    cy.get('#phone').type(user.phone)
    cy.get('#role_id').select('2')
    cy.get('#password').type(password, { log: false })

    cy.get('button[type="submit"]').click()

    cy.contains('Registration successful.')
        .should('be.visible')
}

// Create a completed time record
function completedShift(user) {
    register(user)
    login(user.email, password, 'Employee')

    visit('time_tracking')

    cy.get('button[value="punch_in"]').click()
    cy.contains('Punch In successful.').should('be.visible')

    // Allow enough time for a non-zero rounded hour total
    cy.wait(20000)

    cy.get('button[value="punch_out"]').click()
    cy.contains('Punch Out successful.').should('be.visible')

    cy.get('tbody tr').should('have.length', 1)
    cy.get('tbody tr').should('contain', 'Pending')
}

// Login as employer
function employerLogin() {
    login(
        employer.employerEmail,
        employer.employerPassword,
        'Employer'
    )
}

// Find a specific employee time record
function recordRow(user) {
    cy.visit(
        base + 'manage_records.php?search=' +
        encodeURIComponent(user.name)
    )

    return cy.get('tbody tr')
        .should('have.length', 1)
        .should('contain', user.name)
}

// Find a specific employee account
function employeeRow(user) {
    cy.visit(
        base + 'manage_employees.php?search=' +
        encodeURIComponent(user.email)
    )

    return cy.contains('tbody tr', user.email)
}

describe('Milestone 4 Integration Testing', () => {

 before(() => {
    cy.env(['employerEmail', 'employerPassword']).then((env) => {
        employer = {
            employerEmail: env.employerEmail,
            employerPassword: env.employerPassword
        }

        expect(employer.employerEmail).to.be.a('string')
            .and.not.be.empty

        expect(Boolean(employer.employerPassword))
            .to.equal(true)
    })
})

    // IT-01: Registration and authentication
    it('IT-01 Registration and authentication', () => {
        const user = employee()

        register(user)
        login(user.email, password, 'Employee')

        visit('profile')

        cy.get('[name="email"]')
            .should('have.value', user.email)
    })

    // IT-02: Time tracking and record persistence
    it('IT-02 Punch in/out and record persistence', () => {
        const user = employee()

        completedShift(user)

        login(user.email, password, 'Employee')
        visit('time_tracking')

        cy.get('tbody tr')
            .should('have.length', 1)
            .within(() => {

                cy.get('td').eq(1)
                    .invoke('text')
                    .should('match', /\d{2}:\d{2}/)

                cy.get('td').eq(2)
                    .invoke('text')
                    .should('match', /\d{2}:\d{2}/)

                cy.get('td').eq(3)
                    .should('contain', 'hrs')
            })
    })

    // IT-03: Record approval and employee history
    it('IT-03 Employer approval and employee history', () => {
        const user = employee()

        completedShift(user)
        employerLogin()

        recordRow(user)
            .contains('button', 'Approve')
            .click()

        cy.contains('tbody tr', user.name)
            .should('contain', 'Approved')

        login(user.email, password, 'Employee')
        visit('time_tracking')

        cy.get('tbody tr')
            .should('contain', 'Approved')
    })

    // IT-04: Edit time record and recalculate hours
    it('IT-04 Time record editing and recalculation', () => {
        const user = employee()

        completedShift(user)
        employerLogin()

        recordRow(user)
            .contains('button', 'Approve')
            .click()

        recordRow(user)
            .contains('a', 'Edit')
            .click()

        // Use the previous day for valid past timestamps
        cy.get('[name="punch_in"]')
            .invoke('val')
            .then(value => {

                const day = new Date(
                    value.slice(0, 10) + 'T12:00:00Z'
                )

                day.setUTCDate(day.getUTCDate() - 1)

                const date = day.toISOString().slice(0, 10)

                cy.get('[name="punch_in"]')
                    .clear()
                    .type(date + 'T09:00')

                cy.get('[name="punch_out"]')
                    .clear()
                    .type(date + 'T17:00')
            })

        cy.get('button[type="submit"]').click()

        cy.contains('Time record updated successfully.')
            .should('be.visible')

        login(user.email, password, 'Employee')
        visit('time_tracking')

        cy.get('tbody tr')
            .should('contain', '8.00')
            .and('contain', 'Pending')
    })

    // IT-05: Employee deactivation and reactivation
    it('IT-05 Employee deactivation and reactivation', () => {
        const user = employee()

        register(user)
        employerLogin()

        employeeRow(user)
            .find('input[name="status"][value="Inactive"]')
            .parent('form')
            .find('button')
            .click()

        cy.contains('Employee status updated successfully.')
            .should('be.visible')

        cy.clearCookies()
        visit('login')

        cy.get('[name="email"]').type(user.email)

        cy.get('[name="password"]')
            .type(password, { log: false })

        cy.get('button[type="submit"]').click()

        cy.contains('Your account is inactive.')
            .should('be.visible')

        employerLogin()

        employeeRow(user)
            .find('input[name="status"][value="Active"]')
            .parent('form')
            .find('button')
            .click()

        cy.contains('Employee status updated successfully.')
            .should('be.visible')

        login(user.email, password, 'Employee')
    })

    // IT-06: Announcement creation and visibility
    it('IT-06 Announcement creation and employee visibility', () => {
        const user = employee()
        const title = 'M4 Integration ' + Date.now()

        register(user)
        employerLogin()

        visit('announcements')

        cy.get('[name="title"]').type(title)

        cy.get('[name="message"]')
            .type('Integration testing announcement.')

        cy.contains('button', 'Post Announcement').click()

        cy.contains('Announcement posted successfully.')
            .should('be.visible')

        login(user.email, password, 'Employee')
        visit('announcements')

        cy.contains(title).should('be.visible')

        cy.contains('Integration testing announcement.')
            .should('be.visible')

        cy.get('[name="title"]').should('not.exist')
    })

    // IT-07: Profile update and phone-based authentication
    it('IT-07 Profile update and phone-based login', () => {
        const user = employee()

        const phone = '555' +
            Cypress._.random(1000000, 9999999)

        register(user)
        login(user.email, password, 'Employee')

        visit('profile')

        cy.get('[name="phone"]').clear().type(phone)
        cy.get('button[type="submit"]').click()

        cy.contains('Profile updated successfully')
            .should('be.visible')

        login(phone, password, 'Employee')
        visit('profile')

        cy.get('[name="phone"]')
            .should('have.value', phone)
    })

    // IT-08: Password change and authentication
    it('IT-08 Password change and authentication', () => {
        const user = employee()

        register(user)
        login(user.email, password, 'Employee')

        visit('change_password')

        cy.get('[name="current_password"]')
            .type(password, { log: false })

        cy.get('[name="new_password"]')
            .type(newPassword, { log: false })

        cy.get('[name="confirm_password"]')
            .type(newPassword, { log: false })

        cy.get('button[type="submit"]').click()

        cy.contains('Password updated successfully.')
            .should('be.visible')

        // Verify that the old password no longer works
        cy.clearCookies()
        visit('login')

        cy.get('[name="email"]').type(user.email)

        cy.get('[name="password"]')
            .type(password, { log: false })

        cy.get('button[type="submit"]').click()

        cy.contains('Invalid password')
            .should('be.visible')

        // Verify login using the new password
        login(user.email, newPassword, 'Employee')
    })
})
