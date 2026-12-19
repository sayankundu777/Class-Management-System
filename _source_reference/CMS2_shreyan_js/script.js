/* =========================================================
   CLASS MANAGEMENT SYSTEM
   COMMON REGISTER PAGE
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const registerForm = document.getElementById("registerForm");

    // Run only on the Register page
    if (!registerForm) {
        return;
    }

    const teacherTab = document.getElementById("teacherRoleTab");
    const studentTab = document.getElementById("studentRoleTab");

    const selectedRoleText = document.getElementById("selectedRoleText");
    const selectedRoleIcon = document.getElementById("selectedRoleIcon");

    const identifierLabel = document.getElementById("identifierLabel");
    const identifier = document.getElementById("identifier");

    const registerSubmit = document.getElementById("registerSubmit");
    const registerCard = document.querySelector(".register-card");

    const roleInput = document.getElementById("selectedRole");

    let selectedRole = "student";


    /* =========================================================
       ROLE SELECTION
       ========================================================= */

    function selectRole(role) {

        selectedRole = role;

        // Update hidden role input
        if (roleInput) {
            roleInput.value = role;
        }

        // Update active tab
        teacherTab.classList.remove("active");
        studentTab.classList.remove("active");

        if (role === "teacher") {

            teacherTab.classList.add("active");

            registerCard.classList.remove("student-theme");
            registerCard.classList.add("teacher-theme");

            selectedRoleText.textContent = "Teacher";

            selectedRoleIcon.innerHTML =
                '<i class="fa-solid fa-chalkboard-user"></i>';

            identifierLabel.textContent = "Employee ID";
            identifier.placeholder = "Enter your employee ID";

            registerSubmit.innerHTML =
                '<i class="fa-solid fa-user-plus"></i> Create Teacher Account';

        } else {

            studentTab.classList.add("active");

            registerCard.classList.remove("teacher-theme");
            registerCard.classList.add("student-theme");

            selectedRoleText.textContent = "Student";

            selectedRoleIcon.innerHTML =
                '<i class="fa-solid fa-user-graduate"></i>';

            identifierLabel.textContent = "Student ID";
            identifier.placeholder = "Enter your student ID";

            registerSubmit.innerHTML =
                '<i class="fa-solid fa-user-plus"></i> Create Student Account';
        }
    }


    /* =========================================================
       ROLE FROM URL
       ========================================================= */

    const params = new URLSearchParams(window.location.search);
    const urlRole = params.get("role");

    if (urlRole === "teacher") {

        // Open Teacher registration
        selectRole("teacher");

        teacherTab.classList.remove("hidden-role");
        studentTab.classList.add("hidden-role");

    } else if (urlRole === "student") {

        // Open Student registration
        selectRole("student");

        teacherTab.classList.add("hidden-role");
        studentTab.classList.remove("hidden-role");

    } else {

        // Default registration from landing page
        teacherTab.classList.remove("hidden-role");
        studentTab.classList.remove("hidden-role");

        selectRole("student");
    }


    /* =========================================================
       ROLE BUTTONS
       ========================================================= */

    teacherTab.addEventListener("click", function (event) {

        event.preventDefault();

        if (!teacherTab.classList.contains("hidden-role")) {
            selectRole("teacher");
        }
    });

    studentTab.addEventListener("click", function (event) {

        event.preventDefault();

        if (!studentTab.classList.contains("hidden-role")) {
            selectRole("student");
        }
    });


    /* =========================================================
       PASSWORD SHOW / HIDE
       ========================================================= */

    document.querySelectorAll("[data-toggle-password]").forEach(function (button) {

        button.addEventListener("click", function (event) {

            event.preventDefault();

            const inputId = button.getAttribute("data-toggle-password");
            const input = document.getElementById(inputId);
            const icon = button.querySelector("i");

            if (!input) {
                return;
            }

            if (input.type === "password") {

                input.type = "text";

                if (icon) {
                    icon.classList.remove("fa-eye");
                    icon.classList.add("fa-eye-slash");
                }

            } else {

                input.type = "password";

                if (icon) {
                    icon.classList.remove("fa-eye-slash");
                    icon.classList.add("fa-eye");
                }
            }
        });
    });


    /* =========================================================
       ERROR MESSAGE FUNCTIONS
       ========================================================= */

    function showError(input, message) {

        clearError(input);

        input.classList.add("input-error");

        const error = document.createElement("small");

        error.className = "form-error";
        error.textContent = message;

        const parent = input.parentElement
            ? input.parentElement.parentElement
            : null;

        if (parent) {
            parent.appendChild(error);
        }
    }


    function clearError(input) {

        if (!input) {
            return;
        }

        input.classList.remove("input-error");

        const parent = input.parentElement
            ? input.parentElement.parentElement
            : null;

        if (parent) {

            const oldError = parent.querySelector(".form-error");

            if (oldError) {
                oldError.remove();
            }
        }
    }


    /* =========================================================
       VALIDATE FULL NAME
       ========================================================= */

    function validateName() {

        const fullName = document.getElementById("fullName");
        const value = fullName.value.trim();

        if (value === "") {

            showError(fullName, "Full name is required.");
            return false;
        }

        const namePattern = /^[A-Za-z]+(?:[ .'-][A-Za-z]+)*$/;

        if (!namePattern.test(value)) {

            showError(
                fullName,
                "Name can contain English letters, spaces, dot, apostrophe and hyphen only."
            );

            return false;
        }

        if (value.length < 2) {

            showError(
                fullName,
                "Name must contain at least 2 characters."
            );

            return false;
        }

        clearError(fullName);
        return true;
    }


    /* =========================================================
       VALIDATE EMAIL
       ========================================================= */

    function validateEmail() {

        const email = document.getElementById("email");
        const value = email.value.trim();

        if (value === "") {

            showError(email, "Email address is required.");
            return false;
        }

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

        if (!emailPattern.test(value)) {

            showError(email, "Enter a valid email address.");
            return false;
        }

        clearError(email);
        return true;
    }


    /* =========================================================
       VALIDATE STUDENT ID / EMPLOYEE ID
       ========================================================= */

    function validateIdentifier() {

        const value = identifier.value.trim();

        if (value === "") {

            showError(
                identifier,
                selectedRole === "teacher"
                    ? "Employee ID is required."
                    : "Student ID is required."
            );

            return false;
        }

        clearError(identifier);
        return true;
    }


    /* =========================================================
       VALIDATE DEPARTMENT
       ========================================================= */

    function validateDepartment() {

        const department = document.getElementById("department");
        const value = department.value.trim();

        if (value === "") {

            showError(department, "Department is required.");
            return false;
        }

        clearError(department);
        return true;
    }


    /* =========================================================
       VALIDATE PASSWORD
       ========================================================= */

    function validatePassword() {

        const password = document.getElementById("password");
        const value = password.value;

        if (value === "") {

            showError(password, "Password is required.");
            return false;
        }

        if (value.length < 8) {

            showError(
                password,
                "Password must contain at least 8 characters."
            );

            return false;
        }

        clearError(password);
        return true;
    }


    /* =========================================================
       VALIDATE CONFIRM PASSWORD
       ========================================================= */

    function validateConfirmPassword() {

        const password = document.getElementById("password");

        const confirmPassword =
            document.getElementById("confirmPassword");

        if (confirmPassword.value === "") {

            showError(
                confirmPassword,
                "Please confirm your password."
            );

            return false;
        }

        if (password.value !== confirmPassword.value) {

            showError(
                confirmPassword,
                "Passwords do not match."
            );

            return false;
        }

        clearError(confirmPassword);
        return true;
    }


    /* =========================================================
       VALIDATE TERMS AND CONDITIONS
       ========================================================= */

    function validateTerms() {

        const terms = document.getElementById("terms");

        const parent = terms.parentElement
            ? terms.parentElement.parentElement
            : null;

        if (parent) {

            const oldError = parent.querySelector(".form-error");

            if (oldError) {
                oldError.remove();
            }
        }

        if (!terms.checked) {

            const error = document.createElement("small");

            error.className = "form-error";
            error.textContent =
                "You must agree to the terms and conditions.";

            if (parent) {
                parent.appendChild(error);
            }

            return false;
        }

        return true;
    }
    /* =========================================================
       REAL-TIME VALIDATION
       ========================================================= */

    document.getElementById("fullName")
        .addEventListener("blur", validateName);

    document.getElementById("email")
        .addEventListener("blur", validateEmail);

    identifier.addEventListener("blur", validateIdentifier);

    document.getElementById("department")
        .addEventListener("blur", validateDepartment);

    document.getElementById("password")
        .addEventListener("blur", validatePassword);

    document.getElementById("confirmPassword")
        .addEventListener("blur", validateConfirmPassword);


    /* =========================================================
       FORM SUBMISSION
       ========================================================= */

    registerForm.addEventListener("submit", function (event) {

        event.preventDefault();

        const nameValid = validateName();
        const emailValid = validateEmail();
        const identifierValid = validateIdentifier();
        const departmentValid = validateDepartment();
        const passwordValid = validatePassword();
        const confirmPasswordValid = validateConfirmPassword();
        const termsValid = validateTerms();

        const formValid =
            nameValid &&
            emailValid &&
            identifierValid &&
            departmentValid &&
            passwordValid &&
            confirmPasswordValid &&
            termsValid;

        if (!formValid) {
            return;
        }

        // Ensure the selected role is sent to PHP
        if (roleInput) {
            roleInput.value = selectedRole;
        }

        // Submit the form to register.php
        registerForm.submit();
    });

});


/* =========================================================
   TEACHER LOGIN PAGE
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const loginForm = document.getElementById("teacherLoginForm");

    // Run only on the Teacher Login page
    if (!loginForm) {
        return;
    }

    const loginId = document.getElementById("loginId");

    const password = document.getElementById("loginPassword");

    const message = document.getElementById("teacherLoginMessage");

    const forgotPasswordLink =
        document.getElementById("forgotPasswordLink");


    /* =========================================================
       SHOW LOGIN MESSAGE
       ========================================================= */

    function showLoginMessage(text, type) {

        if (!message) {
            return;
        }

        message.textContent = text;
        message.className = "teacher-login-message " + type;
    }


    /* =========================================================
       CLEAR LOGIN ERRORS
       ========================================================= */

    loginId.addEventListener("input", function () {

        loginId.classList.remove("input-error");

        showLoginMessage("", "");
    });

    password.addEventListener("input", function () {

        password.classList.remove("input-error");

        showLoginMessage("", "");
    });


    /* =========================================================
       TEACHER LOGIN VALIDATION
       ========================================================= */

    loginForm.addEventListener("submit", function (event) {

        event.preventDefault();

        showLoginMessage("", "");

        loginId.classList.remove("input-error");
        password.classList.remove("input-error");

        const enteredLoginId = loginId.value.trim();

        const enteredPassword = password.value;

        // Validate Email or Employee ID
        if (enteredLoginId === "") {

            loginId.classList.add("input-error");

            showLoginMessage(
                "Please enter your email address or employee ID.",
                "error"
            );

            loginId.focus();
            return;
        }

        // Validate Password
        if (enteredPassword.trim() === "") {

            password.classList.add("input-error");

            showLoginMessage(
                "Please enter your password.",
                "error"
            );

            password.focus();
            return;
        }

        /*
         * Frontend validation only.
         * Actual authentication requires a PHP backend.
         */
        // Submit login details to PHP for database authentication
        loginForm.submit();
    });


    /* =========================================================
       FORGOT PASSWORD
       ========================================================= */

    if (forgotPasswordLink) {

        forgotPasswordLink.addEventListener("click", function (event) {

            event.preventDefault();

            showLoginMessage(
                "Please contact the administrator to reset your password.",
                "error"
            );
        });
    }

});


/* =====================================
   TEACHER DASHBOARD INTERACTIONS
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    const profileButton = document.getElementById(
        "teacherProfileButton"
    );

    const profileDropdown = document.getElementById(
        "teacherProfileDropdown"
    );

    const notificationButton = document.getElementById(
        "notificationButton"
    );


    // Teacher profile dropdown
    if (profileButton && profileDropdown) {

        profileButton.addEventListener("click", function (event) {

            event.stopPropagation();

            profileDropdown.classList.toggle("show");

        });

        document.addEventListener("click", function (event) {

            if (
                !profileButton.contains(event.target) &&
                !profileDropdown.contains(event.target)
            ) {
                profileDropdown.classList.remove("show");
            }

        });

    }


    // Notification button
    if (notificationButton) {

        notificationButton.addEventListener("click", function () {

            alert("You have no new notifications.");

        });

    }

});


/* =====================================
   MY CLASSES PAGE
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    const classesGrid = document.getElementById("classesGrid");

    // My Classes page na hole ei code run korbe na
    if (!classesGrid) return;

    const classModal = document.getElementById("classModal");
    const createClassForm = document.getElementById("createClassForm");

    const searchInput = document.getElementById("searchClass");
    const semesterFilter = document.getElementById("semesterFilter");
    const sectionFilter = document.getElementById("sectionFilter");

    const totalClasses = document.getElementById("totalClasses");
    const totalSubjects = document.getElementById("totalSubjects");
    const totalStudents = document.getElementById("totalStudents");

    const classCount = document.getElementById("classCount");
    const noClasses = document.getElementById("noClasses");
    const formMessage = document.getElementById("classFormMessage");

    let allClasses = [];


    // Open modal
    window.openClassModal = function () {
        classModal.classList.add("active");
        formMessage.textContent = "";
        formMessage.className = "";
    };


    // Close modal
    window.closeClassModal = function () {
        classModal.classList.remove("active");
    };


    // Escape HTML to prevent injected markup
    function escapeHTML(value) {
        return String(value ?? "").replace(/[&<>"']/g, function (char) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[char];
        });
    }


    // Format time
    function formatTime(time) {
        if (!time) return "Not set";

        const parts = time.split(":");
        let hour = Number(parts[0]);
        const minute = parts[1];

        const period = hour >= 12 ? "PM" : "AM";

        hour = hour % 12 || 12;

        return `${hour}:${minute} ${period}`;
    }


    // Load classes from database
    async function loadClasses() {

        classesGrid.innerHTML = "<p>Loading classes...</p>";

        try {
            const response = await fetch("get_classes.php", {
                credentials: "same-origin"
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || "Unable to load classes.");
            }

            allClasses = data.classes || [];

            totalClasses.textContent = data.total_classes;
            totalSubjects.textContent = data.total_subjects;
            totalStudents.textContent = data.total_students;

            renderClasses();

        } catch (error) {
            classesGrid.innerHTML = "";

            noClasses.style.display = "block";
            noClasses.querySelector("h3").textContent = "Unable to Load Classes";
            noClasses.querySelector("p").textContent = error.message;
            classCount.textContent = "Please try again";
        }
    }


    // Display class cards
    function renderClasses() {

        const searchTerm = searchInput.value.trim().toLowerCase();
        const selectedSemester = semesterFilter.value;
        const selectedSection = sectionFilter.value;

        const filteredClasses = allClasses.filter(function (item) {

            const searchMatch =
                String(item.class_name).toLowerCase().includes(searchTerm) ||
                String(item.subject_name).toLowerCase().includes(searchTerm) ||
                String(item.class_code).toLowerCase().includes(searchTerm);

            const semesterMatch =
                !selectedSemester || item.semester === selectedSemester;

            const sectionMatch =
                !selectedSection || item.section === selectedSection;

            return searchMatch && semesterMatch && sectionMatch;
        });

        classCount.textContent =
            `${filteredClasses.length} ${filteredClasses.length === 1 ? "class" : "classes"}`;

        if (filteredClasses.length === 0) {
            classesGrid.innerHTML = "";
            noClasses.style.display = "block";
            noClasses.querySelector("h3").textContent = "No Classes Found";
            noClasses.querySelector("p").textContent =
                "Create a new class or change your search filters.";
            return;
        }

        noClasses.style.display = "none";

        classesGrid.innerHTML = filteredClasses.map(function (item) {

            const id = Number(item.id);

            return `
                <article class="class-card">

                    <div class="class-card-top">

                        <div class="class-card-icon">
                            <i class="fa-solid fa-book-open"></i>
                        </div>

                        <div class="class-card-title">
                            <h3>${escapeHTML(item.class_name)}</h3>
                            <p>${escapeHTML(item.subject_name)}</p>
                        </div>

                        <span class="class-code">
                            ${escapeHTML(item.class_code)}
                        </span>

                    </div>

                    <div class="class-card-details">

                        <div class="class-detail">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <div>
                                <span>Semester</span>
                                <strong>${escapeHTML(item.semester)}</strong>
                            </div>
                        </div>

                        <div class="class-detail">
                            <i class="fa-solid fa-users"></i>
                            <div>
                                <span>Section</span>
                                <strong>${escapeHTML(item.section)}</strong>
                            </div>
                        </div>

                        <div class="class-detail">
                            <i class="fa-solid fa-calendar-days"></i>
                            <div>
                                <span>Schedule</span>
                                <strong>
                                    ${escapeHTML(item.schedule_day)},
                                    ${escapeHTML(formatTime(item.start_time))}
                                </strong>
                            </div>
                        </div>

                        <div class="class-detail">
                            <i class="fa-solid fa-door-open"></i>
                            <div>
                                <span>Room</span>
                                <strong>${escapeHTML(item.room_number || "Not assigned")}</strong>
                            </div>
                        </div>

                        <div class="class-detail">
                            <i class="fa-solid fa-user-graduate"></i>
                            <div>
                                <span>Total Enrollments</span>
                                <strong>${Number(item.total_students)}</strong>
                            </div>
                        </div>

                        <div class="class-detail">
                            <i class="fa-solid fa-calendar-check"></i>
                            <div>
                                <span>Academic Year</span>
                                <strong>${escapeHTML(item.academic_year)}</strong>
                            </div>
                        </div>

                    </div>

                    <div class="class-card-actions">

                        <button type="button"
                                class="class-action-btn primary"
                                data-action="details"
                                data-id="${id}">
                            <i class="fa-solid fa-eye"></i>
                            View Details
                        </button>

                        <button type="button"
                                class="class-action-btn"
                                data-action="students"
                                data-id="${id}">
                            <i class="fa-solid fa-users"></i>
                            View Students
                        </button>

                        <button type="button"
                                class="class-action-btn"
                                data-action="attendance"
                                data-id="${id}">
                            <i class="fa-solid fa-clipboard-check"></i>
                            Attendance
                        </button>

                    </div>

                </article>
            `;
        }).join("");
    }


    // Search and filters
    searchInput.addEventListener("input", renderClasses);
    semesterFilter.addEventListener("change", renderClasses);
    sectionFilter.addEventListener("change", renderClasses);


    // Create class
    createClassForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        formMessage.textContent = "";
        formMessage.className = "";

        const formData = new FormData(createClassForm);
        const data = Object.fromEntries(formData.entries());

        const submitButton = createClassForm.querySelector(
            'button[type="submit"]'
        );

        submitButton.disabled = true;
        submitButton.textContent = "Creating...";

        try {

            const response = await fetch("create_class.php", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Unable to create class.");
            }

            formMessage.textContent = result.message;
            formMessage.className = "success";

            createClassForm.reset();

            await loadClasses();

            setTimeout(function () {
                closeClassModal();
            }, 700);

        } catch (error) {

            formMessage.textContent = error.message;
            formMessage.className = "error";

        } finally {

            submitButton.disabled = false;

            submitButton.innerHTML =
                '<i class="fa-solid fa-plus"></i> Create Class';
        }
    });


    // Close modal by clicking outside
    classModal.addEventListener("click", function (event) {
        if (event.target === classModal) {
            closeClassModal();
        }
    });


    // Close modal using Escape key
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeClassModal();
        }
    });


    // Buttons whose destination pages are not built yet
    classesGrid.addEventListener("click", function (event) {

        const button = event.target.closest("button[data-action]");

        if (!button) return;

        const classId = Number(button.dataset.id);
        const action = button.dataset.action;

        const selectedClass = allClasses.find(function (item) {
            return Number(item.id) === classId;
        });

        if (!selectedClass) return;

        if (action === "details") {
            alert(
                "Class: " + selectedClass.class_name +
                "\nSubject: " + selectedClass.subject_name +
                "\nCode: " + selectedClass.class_code +
                "\nSemester: " + selectedClass.semester +
                "\nSection: " + selectedClass.section
            );
        }

        if (action === "students") {
            alert("Student list page ekhono connect kora hoyni.");
        }

        if (action === "attendance") {
            alert("Attendance page ekhono connect kora hoyni.");
        }
    });


    // Initial load
    loadClasses();

});
// Open Create Class Modal
function openClassModal() {
    const modal = document.getElementById("classModal");

    if (modal) {
        modal.style.display = "flex";
    }
}

// Close Create Class Modal
function closeClassModal() {
    const modal = document.getElementById("classModal");

    if (modal) {
        modal.style.display = "none";
    }
}

// Close modal when clicking outside
document.addEventListener("click", function (event) {
    const modal = document.getElementById("classModal");

    if (modal && event.target === modal) {
        closeClassModal();
    }
});


/* ========================================
   STUDENT MANAGEMENT SYSTEM
======================================== */

document.addEventListener("DOMContentLoaded", function () {

    /* Search and Filter Students */

    const searchInput = document.getElementById("studentSearch");
    const semesterFilter = document.getElementById("semesterFilter");
    const sectionFilter = document.getElementById("sectionFilter");
    const studentsTable = document.getElementById("studentsTable");

    function filterStudents() {

        if (!studentsTable) {
            return;
        }

        const searchText = searchInput
            ? searchInput.value.trim().toLowerCase()
            : "";

        const selectedSemester = semesterFilter
            ? semesterFilter.value.trim().toLowerCase()
            : "";

        const selectedSection = sectionFilter
            ? sectionFilter.value.trim().toLowerCase()
            : "";

        const rows = studentsTable.querySelectorAll("tr");

        rows.forEach(function (row) {

            // Ignore empty-state rows
            if (!row.dataset.semester && !row.dataset.section) {
                return;
            }

            const rowText = row.textContent.toLowerCase();

            const rowSemester = (
                row.dataset.semester || ""
            ).toLowerCase();

            const rowSection = (
                row.dataset.section || ""
            ).toLowerCase();

            const matchesSearch =
                rowText.includes(searchText);

            const matchesSemester =
                selectedSemester === "" ||
                rowSemester === selectedSemester;

            const matchesSection =
                selectedSection === "" ||
                rowSection === selectedSection;

            row.style.display =
                matchesSearch &&
                matchesSemester &&
                matchesSection
                    ? ""
                    : "none";
        });
    }

    if (searchInput) {
        searchInput.addEventListener("input", filterStudents);
    }

    if (semesterFilter) {
        semesterFilter.addEventListener("change", filterStudents);
    }

    if (sectionFilter) {
        sectionFilter.addEventListener("change", filterStudents);
    }


    /* Confirm Student Deletion */

    const deleteForms = document.querySelectorAll(".student-delete-form");

    deleteForms.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const confirmed = window.confirm(
                "Are you sure you want to delete this student?"
            );

            if (!confirmed) {
                event.preventDefault();
            }

        });

    });


    /* Confirm Password Validation */

    const studentForm = document.getElementById("addStudentForm");

    if (studentForm) {

        studentForm.addEventListener("submit", function (event) {

            const password = document.getElementById("password");
            const confirmPassword =
                document.getElementById("confirm_password");

            if (!password || !confirmPassword) {
                return;
            }

            if (password.value.length < 8) {

                event.preventDefault();

                alert("Password must contain at least 8 characters.");

                password.focus();

                return;
            }

            if (password.value !== confirmPassword.value) {

                event.preventDefault();

                alert("Passwords do not match.");

                confirmPassword.focus();
            }

        });

    }

});


/* =================================
   GRADES MANAGEMENT
================================= */

document.addEventListener("DOMContentLoaded", function () {


    // Reload matching subjects when Stream or Semester changes.
    const gradesFilterForm = document.getElementById("gradesFilterForm");

    if (gradesFilterForm) {
        const semesterSelect = gradesFilterForm.querySelector('select[name="semester"]');
        const streamSelect = gradesFilterForm.querySelector('select[name="stream"]');

        function reloadGradeSubjects() {
            const subjectSelect = gradesFilterForm.querySelector(
                'select[name="subject_name"]'
            );

            if (subjectSelect) {
                subjectSelect.value = "";
            }

            gradesFilterForm.submit();
        }

        if (semesterSelect) {
            semesterSelect.addEventListener("change", reloadGradeSubjects);
        }

        if (streamSelect) {
            streamSelect.addEventListener("change", reloadGradeSubjects);
        }
    }

    // Exam Type and Total Marks
    const examType = document.getElementById("examType");
    const totalMarks = document.getElementById("totalMarks");

    function updateTotalMarks() {

        if (!examType || !totalMarks) return;

        if (examType.value === "Internal") {
            totalMarks.value = 50;
        } else {
            totalMarks.value = 100;
        }
    }

    if (examType) {
        examType.addEventListener("change", updateTotalMarks);
        updateTotalMarks();
    }


    // Automatic Grade Calculation
    const marksInputs = document.querySelectorAll(".obtained-marks");

    marksInputs.forEach(function (input) {

        input.addEventListener("input", function () {

            const row = input.closest("tr");

            const total = parseFloat(input.max);
            const obtained = parseFloat(input.value);

            const gradeElement = row.querySelector(".grade-result");

            if (
                input.value === "" ||
                isNaN(obtained) ||
                obtained < 0 ||
                obtained > total
            ) {
                gradeElement.textContent = "-";
                return;
            }

            const percentage = (obtained / total) * 100;

            let grade;

            if (percentage >= 90) {
                grade = "A+";
            } else if (percentage >= 80) {
                grade = "A";
            } else if (percentage >= 70) {
                grade = "B";
            } else if (percentage >= 60) {
                grade = "C";
            } else if (percentage >= 50) {
                grade = "D";
            } else {
                grade = "F";
            }

            gradeElement.textContent = grade;

        });

    });

});
/* =====================================
   TEACHER PROFILE PICTURE UPLOAD
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    const pictureInput = document.getElementById("profilePictureInput");
    const uploadButton = document.getElementById("uploadPictureButton");

    if (pictureInput && uploadButton) {

        pictureInput.addEventListener("change", function () {

            uploadButton.disabled = pictureInput.files.length === 0;

        });

    }

});
/* =====================================
   TEACHER SIGNATURE UPLOAD
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    const signatureInput = document.getElementById("signatureInput");

    const uploadSignatureButton = document.getElementById(
        "uploadSignatureButton"
    );

    if (signatureInput && uploadSignatureButton) {

        signatureInput.addEventListener("change", function () {

            uploadSignatureButton.disabled =
                signatureInput.files.length === 0;

        });

    }

});

/* Assignments & Notes page search and filter */
document.addEventListener("DOMContentLoaded", function () {
    const search = document.getElementById("resourceSearch");
    const typeFilter = document.getElementById("resourceTypeFilter");
    const cards = Array.from(document.querySelectorAll(".an-resource-card"));
    const noResults = document.getElementById("noResourceResults");

    if (!search || !typeFilter || !noResults) return;

    function filterAcademicResources() {
        const term = search.value.toLowerCase().trim();
        const type = typeFilter.value;
        let visible = 0;

        cards.forEach(function (card) {
            const matchesText = (card.dataset.search || "").includes(term);
            const matchesType = type === "all" || card.dataset.type === type;
            const show = matchesText && matchesType;
            card.hidden = !show;
            if (show) visible++;
        });

        noResults.hidden = visible !== 0 || cards.length === 0;
    }

    search.addEventListener("input", filterAcademicResources);
    typeFilter.addEventListener("change", filterAcademicResources);
});
/* =========================================
   STUDENTS PAGE - SEARCH & FILTER
   ========================================= */

document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("studentSearch");
    const semesterFilter = document.getElementById("semesterFilter");
    const streamFilter = document.getElementById("streamFilter");
    const sectionFilter = document.getElementById("sectionFilter");

    const tableBody = document.getElementById("studentsTable");
    const noResults = document.getElementById("noStudentsMessage");

    if (!searchInput || !semesterFilter || !streamFilter || !sectionFilter) {
        return;
    }

    function filterStudents() {

        const searchText = searchInput.value.toLowerCase().trim();
        const semester = semesterFilter.value.toLowerCase();
        const stream = streamFilter.value.toLowerCase();
        const section = sectionFilter.value.toLowerCase();

        const rows = tableBody.querySelectorAll("tr[data-semester]");

        let visibleCount = 0;

        rows.forEach(function (row) {

            const rowText = row.innerText.toLowerCase();

            const rowSemester = (row.dataset.semester || "").toLowerCase();
            const rowStream = (row.dataset.stream || "").toLowerCase();
            const rowSection = (row.dataset.section || "").toLowerCase();

            const matchesSearch = rowText.includes(searchText);
            const matchesSemester = semester === "" || rowSemester === semester;
            const matchesStream = stream === "" || rowStream === stream;
            const matchesSection = section === "" || rowSection === section;

            const isVisible =
                matchesSearch &&
                matchesSemester &&
                matchesStream &&
                matchesSection;

            row.style.display = isVisible ? "" : "none";

            if (isVisible) {
                visibleCount++;
            }

        });

        if (noResults) {
            noResults.hidden = visibleCount !== 0 || rows.length === 0;
        }
    }

    searchInput.addEventListener("input", filterStudents);
    semesterFilter.addEventListener("change", filterStudents);
    streamFilter.addEventListener("change", filterStudents);
    sectionFilter.addEventListener("change", filterStudents);

});
/* =========================================
   ASSIGNMENTS & NOTES
   DYNAMIC SUBJECT DROPDOWN
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    const streamSelects = document.querySelectorAll(".an-stream-select");

    streamSelects.forEach(function (streamSelect) {

        const form = streamSelect.closest("form");

        const semesterSelect = form.querySelector(".an-semester-select");
        const subjectSelect = form.querySelector(".an-subject-select");

        if (!semesterSelect || !subjectSelect) {
            return;
        }

        const allSubjects = Array.from(subjectSelect.options).slice(1);

        function filterSubjects() {

            const selectedStream = streamSelect.value;
            const selectedSemester = semesterSelect.value;

            subjectSelect.innerHTML = "";

            const defaultOption = document.createElement("option");

            defaultOption.value = "";
            defaultOption.textContent = "Select Subject";

            subjectSelect.appendChild(defaultOption);

            if (!selectedStream || !selectedSemester) {
                return;
            }

            let subjectCount = 0;

            allSubjects.forEach(function (option) {

                const subjectStream = option.dataset.stream;
                const subjectSemester = option.dataset.semester;

                if (
                    subjectStream === selectedStream &&
                    subjectSemester === selectedSemester
                ) {

                    subjectSelect.appendChild(option.cloneNode(true));

                    subjectCount++;
                }

            });

            if (subjectCount === 0) {

                const emptyOption = document.createElement("option");

                emptyOption.value = "";
                emptyOption.textContent = "No subjects available";

                subjectSelect.appendChild(emptyOption);
            }

        }

        streamSelect.addEventListener("change", filterSubjects);

        semesterSelect.addEventListener("change", filterSubjects);

    });


    /* =====================================
       RESOURCE SEARCH AND FILTER
    ===================================== */

    const searchInput = document.getElementById("resourceSearch");

    const typeFilter = document.getElementById("resourceTypeFilter");

    const resourceList = document.getElementById("resourceList");

    const noResults = document.getElementById("noResourceResults");

    if (searchInput && typeFilter && resourceList) {

        function filterResources() {

            const searchText = searchInput.value.toLowerCase().trim();

            const selectedType = typeFilter.value.toLowerCase();

            const resources = resourceList.querySelectorAll(".an-resource-card");

            let visibleCount = 0;

            resources.forEach(function (resource) {

                const resourceType = (resource.dataset.type || "").toLowerCase();

                const resourceText = (resource.dataset.search || "").toLowerCase();

                const matchesSearch = resourceText.includes(searchText);

                const matchesType =
                    selectedType === "all" ||
                    selectedType === resourceType;

                const visible = matchesSearch && matchesType;

                resource.style.display = visible ? "" : "none";

                if (visible) {
                    visibleCount++;
                }

            });

            if (noResults) {

                noResults.hidden =
                    visibleCount !== 0 ||
                    resources.length === 0;

            }

        }

        searchInput.addEventListener("input", filterResources);

        typeFilter.addEventListener("change", filterResources);

    }

});
/* =========================================
   ASSIGNMENTS & NOTES
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    /* STREAM - SEMESTER - SUBJECT */

    document.querySelectorAll(".an-stream-select").forEach(function (streamSelect) {

        const form = streamSelect.closest("form");

        const semesterSelect = form.querySelector(".an-semester-select");
        const subjectSelect = form.querySelector(".an-subject-select");

        if (!semesterSelect || !subjectSelect) return;

        const allSubjects = Array.from(subjectSelect.options).slice(1);

        function filterSubjects() {

            const selectedStream = streamSelect.value;
            const selectedSemester = semesterSelect.value;

            const semesterNumber = selectedSemester.match(/\d+/)?.[0] || "";

            subjectSelect.innerHTML = "";

            const defaultOption = document.createElement("option");

            defaultOption.value = "";
            defaultOption.textContent = "Select Subject";

            subjectSelect.appendChild(defaultOption);

            if (!selectedStream || !semesterNumber) return;

            let count = 0;

            allSubjects.forEach(function (option) {

                const subjectStream = option.dataset.stream;
                const subjectSemester = option.dataset.semester;

                if (
                    subjectStream.trim().toLowerCase() === selectedStream.trim().toLowerCase() &&
                    subjectSemester === semesterNumber
                ) {

                    subjectSelect.appendChild(option.cloneNode(true));

                    count++;
                }

            });

            if (count === 0) {

                const emptyOption = document.createElement("option");

                emptyOption.value = "";
                emptyOption.textContent = "No subjects available";

                subjectSelect.appendChild(emptyOption);
            }

        }

        streamSelect.addEventListener("change", filterSubjects);

        semesterSelect.addEventListener("change", filterSubjects);

    });


    /* RESOURCE SEARCH */

    const searchInput = document.getElementById("resourceSearch");

    const typeFilter = document.getElementById("resourceTypeFilter");

    const resourceList = document.getElementById("resourceList");

    const noResults = document.getElementById("noResourceResults");

    if (searchInput && typeFilter && resourceList) {

        function filterResources() {

            const searchText = searchInput.value.toLowerCase().trim();

            const selectedType = typeFilter.value.toLowerCase();

            const resources = resourceList.querySelectorAll(".an-resource-card");

            let visibleCount = 0;

            resources.forEach(function (resource) {

                const resourceType = (resource.dataset.type || "").toLowerCase();

                const resourceText = (resource.dataset.search || "").toLowerCase();

                const matchesSearch = resourceText.includes(searchText);

                const matchesType =
                    selectedType === "all" ||
                    selectedType === resourceType;

                const visible = matchesSearch && matchesType;

                resource.style.display = visible ? "" : "none";

                if (visible) visibleCount++;

            });

            if (noResults) {
                noResults.hidden =
                    visibleCount !== 0 || resources.length === 0;
            }

        }

        searchInput.addEventListener("input", filterResources);

        typeFilter.addEventListener("change", filterResources);

    }

});
/* =========================================
   ASSIGNMENTS & NOTES
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    /* STREAM - SEMESTER - SUBJECT */

    document.querySelectorAll(".an-stream-select").forEach(function (streamSelect) {

        const form = streamSelect.closest("form");

        const semesterSelect = form.querySelector(".an-semester-select");
        const subjectSelect = form.querySelector(".an-subject-select");

        if (!semesterSelect || !subjectSelect) return;

        const allSubjects = Array.from(subjectSelect.options).slice(1);

        function filterSubjects() {

            const selectedStream = streamSelect.value;
            const selectedSemester = semesterSelect.value;

            const semesterNumber = selectedSemester.match(/\d+/)?.[0] || "";

            subjectSelect.innerHTML = "";

            const defaultOption = document.createElement("option");

            defaultOption.value = "";
            defaultOption.textContent = "Select Subject";

            subjectSelect.appendChild(defaultOption);

            if (!selectedStream || !semesterNumber) return;

            let count = 0;

            allSubjects.forEach(function (option) {

                const subjectStream = option.dataset.stream;
                const subjectSemester = option.dataset.semester;

                if (
                    subjectStream.trim().toLowerCase() === selectedStream.trim().toLowerCase() &&
                    subjectSemester === semesterNumber
                ) {

                    subjectSelect.appendChild(option.cloneNode(true));
                    count++;

                }

            });

            if (count === 0) {

                const emptyOption = document.createElement("option");

                emptyOption.value = "";
                emptyOption.textContent = "No subjects available";

                subjectSelect.appendChild(emptyOption);

            }

        }

        streamSelect.addEventListener("change", filterSubjects);

        semesterSelect.addEventListener("change", filterSubjects);

    });


    /* RESOURCE SEARCH AND FILTER */

    const searchInput = document.getElementById("resourceSearch");

    const typeFilter = document.getElementById("resourceTypeFilter");

    const resourceList = document.getElementById("resourceList");

    const noResults = document.getElementById("noResourceResults");

    if (searchInput && typeFilter && resourceList) {

        function filterResources() {

            const searchText = searchInput.value.toLowerCase().trim();

            const selectedType = typeFilter.value.toLowerCase();

            const resources = resourceList.querySelectorAll(".an-resource-card");

            let visibleCount = 0;

            resources.forEach(function (resource) {

                const resourceType = (resource.dataset.type || "").toLowerCase();

                const resourceText = (resource.dataset.search || "").toLowerCase();

                const matchesSearch = resourceText.includes(searchText);

                const matchesType =
                    selectedType === "all" ||
                    selectedType === resourceType;

                const visible = matchesSearch && matchesType;

                resource.style.display = visible ? "" : "none";

                if (visible) visibleCount++;

            });

            if (noResults) {
                noResults.hidden =
                    visibleCount !== 0 || resources.length === 0;
            }

        }

        searchInput.addEventListener("input", filterResources);

        typeFilter.addEventListener("change", filterResources);

    }

});
/* =========================================
   TEACHER ATTENDANCE PAGE
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    const markAllButton = document.getElementById("markAllPresent");

    if (markAllButton) {

        markAllButton.addEventListener("click", function () {

            document.querySelectorAll(
                '.attendance-save-form input[type="radio"][value="Present"]'
            ).forEach(function (input) {

                input.checked = true;

            });

        });

    }

});
/* =========================================
   TEACHER ATTENDANCE PAGE
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    /* =====================================
       STREAM, SEMESTER, SUBJECT, SECTION
    ===================================== */

    const streamSelect = document.getElementById("attendanceStream");

    const semesterSelect = document.getElementById("attendanceSemester");

    const subjectSelect = document.getElementById("attendanceSubject");

    const sectionSelect = document.getElementById("attendanceSection");


    function filterAttendanceOptions() {

        if (
            !streamSelect ||
            !semesterSelect ||
            !subjectSelect ||
            !sectionSelect
        ) {
            return;
        }

        const stream = streamSelect.value;

        const semester = semesterSelect.value;

        const subject = subjectSelect.value;


        /* SUBJECT FILTER */

        Array.from(subjectSelect.options).forEach(function(option, index) {

            if (index === 0) {
                option.hidden = false;
                return;
            }

            const matches =
                option.dataset.stream === stream &&
                option.dataset.semester === semester;

            option.hidden = !matches;

        });


        /* SECTION FILTER */

        Array.from(sectionSelect.options).forEach(function(option, index) {

            if (index === 0) {
                option.hidden = false;
                return;
            }

            const matches =
                option.dataset.stream === stream &&
                option.dataset.semester === semester &&
                option.dataset.subject === subject;

            option.hidden = !matches;

        });


        /* INVALID SELECTED SUBJECT */

        const selectedSubjectOption =
            subjectSelect.options[subjectSelect.selectedIndex];

        if (
            selectedSubjectOption &&
            selectedSubjectOption.hidden
        ) {
            subjectSelect.value = "";
        }


        /* INVALID SELECTED SECTION */

        const selectedSectionOption =
            sectionSelect.options[sectionSelect.selectedIndex];

        if (
            selectedSectionOption &&
            selectedSectionOption.hidden
        ) {
            sectionSelect.value = "";
        }

    }


    if (streamSelect && semesterSelect) {

        streamSelect.addEventListener("change", function() {

            subjectSelect.value = "";
            sectionSelect.value = "";

            filterAttendanceOptions();

        });


        semesterSelect.addEventListener("change", function() {

            subjectSelect.value = "";
            sectionSelect.value = "";

            filterAttendanceOptions();

        });


        subjectSelect.addEventListener("change", function() {

            sectionSelect.value = "";

            filterAttendanceOptions();

        });


        filterAttendanceOptions();

    }


    /* =====================================
       MARK ALL PRESENT
    ===================================== */

    const markAllButton = document.getElementById("markAllPresent");

    if (markAllButton) {

        markAllButton.addEventListener("click", function() {

            document.querySelectorAll(
                '.attendance-save-form input[value="Present"]'
            ).forEach(function(input) {

                input.checked = true;

            });

        });

    }


    /* =====================================
       ATTENDANCE GRAPH
    ===================================== */

    const canvas = document.getElementById("teacherAttendanceChart");

    if (canvas && typeof Chart !== "undefined") {

        const labels = window.attendanceChartLabels || [];

        const values = window.attendanceChartValues || [];

        new Chart(canvas, {

            type: "bar",

            data: {

                labels: labels,

                datasets: [{

                    label: "Attendance Percentage",

                    data: values,

                    backgroundColor: "rgba(66, 135, 232, 0.75)",

                    borderColor: "rgba(48, 112, 202, 1)",

                    borderWidth: 1,

                    borderRadius: 7,

                    maxBarThickness: 55

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: true
                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        max: 100,

                        ticks: {

                            callback: function(value) {
                                return value + "%";
                            }

                        }

                    }

                }

            }

        });

    }


    /* =====================================
       ATTENDANCE HISTORY FILTER
    ===================================== */

    const dateFilter = document.getElementById("attendanceDateFilter");

    const statusFilter = document.getElementById("attendanceStatusFilter");

    const searchInput = document.getElementById("attendanceStudentSearch");

    const clearButton = document.getElementById("clearAttendanceFilters");

    const historyTable = document.getElementById("attendanceHistoryTable");


    if (historyTable) {

        const rows = Array.from(
            historyTable.querySelectorAll("tbody tr[data-date]")
        );

        const noMatch = document.getElementById("noAttendanceMatch");

        const recordCount = document.getElementById("attendanceRecordCount");


        function filterAttendanceHistory() {

            const date = dateFilter.value;

            const status = statusFilter.value;

            const search = searchInput.value.toLowerCase().trim();

            let visibleCount = 0;


            rows.forEach(function(row) {

                const matchesDate =
                    !date || row.dataset.date === date;

                const matchesStatus =
                    status === "all" || row.dataset.status === status;

                const matchesSearch =
                    !search || row.dataset.search.includes(search);

                const show =
                    matchesDate && matchesStatus && matchesSearch;

                row.style.display = show ? "" : "none";

                if (show) {
                    visibleCount++;
                }

            });


            if (noMatch) {
                noMatch.style.display =
                    visibleCount === 0 ? "" : "none";
            }

            if (recordCount) {
                recordCount.textContent =
                    visibleCount + " Records";
            }

        }


        dateFilter.addEventListener("change", filterAttendanceHistory);

        statusFilter.addEventListener("change", filterAttendanceHistory);

        searchInput.addEventListener("input", filterAttendanceHistory);


        clearButton.addEventListener("click", function() {

            dateFilter.value = "";

            statusFilter.value = "all";

            searchInput.value = "";

            filterAttendanceHistory();

        });

    }

});
/* ==========================================
   ATTENDANCE - MARK ALL PRESENT
========================================== */

document.addEventListener("click", function (event) {

    if (event.target.closest("#markAllPresentBtn")) {

        const presentRadios = document.querySelectorAll(
            'input[type="radio"][value="Present"]'
        );

        presentRadios.forEach(function (radio) {
            radio.checked = true;
        });

    }

});