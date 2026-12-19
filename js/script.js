
/* =========================================================
   CLASS MANAGEMENT SYSTEM
   COMMON JAVASCRIPT
   ========================================================= */


/* =========================================================
   STUDENT REGISTRATION PAGE
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const registerForm = document.getElementById("registerForm");
    console.log("Registration form found:", registerForm);
    // Run only on Register page
    if (!registerForm) return;

    const fullName = document.getElementById("fullName");
    const email = document.getElementById("email");
    const identifier = document.getElementById("identifier");
    const semester = document.getElementById("semester");
    const section = document.getElementById("section");
    const password = document.getElementById("password");
    const confirmPassword = document.getElementById("confirmPassword");
    const terms = document.getElementById("terms");

    const roleInput = document.getElementById("selectedRole");
    const registerSubmit = document.getElementById("registerSubmit");

    // Force Student registration
    if (roleInput) {
        roleInput.value = "student";
    }

    // Student registration only
    const teacherTab = document.getElementById("teacherRoleTab");
    const studentTab = document.getElementById("studentRoleTab");

    if (teacherTab) {
        teacherTab.style.display = "none";
    }

    if (studentTab) {
        studentTab.classList.add("active");
    }

    const registerCard = document.querySelector(".register-card");

    if (registerCard) {
        registerCard.classList.remove("teacher-theme");
        registerCard.classList.add("student-theme");
    }

    const selectedRoleText = document.getElementById("selectedRoleText");

    if (selectedRoleText) {
        selectedRoleText.textContent = "Student";
    }

    const selectedRoleIcon = document.getElementById("selectedRoleIcon");

    if (selectedRoleIcon) {
        selectedRoleIcon.innerHTML =
            '<i class="fa-solid fa-user-graduate"></i>';
    }

    const identifierLabel = document.getElementById("identifierLabel");

    if (identifierLabel) {
        identifierLabel.textContent = "Student ID";
    }

    if (identifier) {
        identifier.placeholder = "Enter your student ID";
    }

    if (registerSubmit) {
        registerSubmit.innerHTML =
            '<i class="fa-solid fa-user-plus"></i> Create Student Account';
    }

    // Show Semester and Section
    const semesterGroup = document.getElementById("semesterGroup");
    const sectionGroup = document.getElementById("sectionGroup");

    if (semesterGroup) {
        semesterGroup.style.display = "";
        semesterGroup.classList.remove("hidden");
    }

    if (sectionGroup) {
        sectionGroup.style.display = "";
        sectionGroup.classList.remove("hidden");
    }

    if (semester) {
        semester.disabled = false;
        semester.required = true;
    }

    if (section) {
        section.disabled = false;
        section.required = true;
    }

    // Hide Department
    const departmentGroup = document.getElementById("departmentGroup");
    const department = document.getElementById("department");

    if (departmentGroup) {
        departmentGroup.style.display = "none";
    }

    if (department) {
        department.disabled = true;
        department.required = false;
    }


    /* PASSWORD SHOW / HIDE */

    document.querySelectorAll("[data-toggle-password]").forEach(function (button) {

        button.addEventListener("click", function (event) {

            event.preventDefault();

            const inputId = button.getAttribute("data-toggle-password");
            const input = document.getElementById(inputId);
            const icon = button.querySelector("i");

            if (!input) return;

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


    /* ERROR MESSAGE FUNCTIONS */

    function showError(input, message) {

        if (!input) return;

        clearError(input);

        input.classList.add("input-error");

        const error = document.createElement("small");
        error.className = "form-error";
        error.textContent = message;

        const parent = input.parentElement?.parentElement;

        if (parent) {
            parent.appendChild(error);
        }
    }

    function clearError(input) {

        if (!input) return;

        input.classList.remove("input-error");

        const parent = input.parentElement?.parentElement;

        if (parent) {
            const oldError = parent.querySelector(".form-error");

            if (oldError) {
                oldError.remove();
            }
        }
    }


    /* VALIDATE FULL NAME */

    function validateName() {

        if (!fullName) return false;

        const value = fullName.value.trim();

        if (value === "") {
            showError(fullName, "Full name is required.");
            return false;
        }

        if (value.length < 2 || value.length > 100) {
            showError(fullName, "Name must be between 2 and 100 characters.");
            return false;
        }

        clearError(fullName);
        return true;
    }


    /* VALIDATE EMAIL */

    function validateEmail() {

        if (!email) return false;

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


    /* VALIDATE STUDENT ID */

    function validateIdentifier() {

        if (!identifier) return false;

        const value = identifier.value.trim();

        if (value === "") {
            showError(identifier, "Student ID is required.");
            return false;
        }

        if (value.length > 50) {
            showError(identifier, "Student ID is too long.");
            return false;
        }

        clearError(identifier);
        return true;
    }


    /* VALIDATE SEMESTER */

    function validateSemester() {

        if (!semester) return false;

        const value = semester.value.trim();

        if (value === "") {
            showError(semester, "Please enter your semester.");
            return false;
        }

        if (value.length > 30) {
            showError(semester, "Semester must not exceed 30 characters.");
            return false;
        }

        clearError(semester);
        return true;
    }


    /* VALIDATE SECTION */

    function validateSection() {

        if (!section) return false;

        const value = section.value.trim();

        if (value === "") {
            showError(section, "Please enter your section.");
            return false;
        }

        if (value.length > 30) {
            showError(section, "Section must not exceed 30 characters.");
            return false;
        }

        clearError(section);
        return true;
    }


    /* VALIDATE PASSWORD */

    function validatePassword() {

        if (!password) return false;

        if (password.value === "") {
            showError(password, "Password is required.");
            return false;
        }

        if (password.value.length < 8) {
            showError(password, "Password must contain at least 8 characters.");
            return false;
        }

        clearError(password);
        return true;
    }


    /* VALIDATE CONFIRM PASSWORD */

    function validateConfirmPassword() {

        if (!confirmPassword || !password) return false;

        if (confirmPassword.value === "") {
            showError(confirmPassword, "Please confirm your password.");
            return false;
        }

        if (password.value !== confirmPassword.value) {
            showError(confirmPassword, "Passwords do not match.");
            return false;
        }

        clearError(confirmPassword);
        return true;
    }


    /* VALIDATE TERMS */

    function validateTerms() {

        if (!terms) return false;

        const parent = terms.parentElement?.parentElement;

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


    /* REAL-TIME VALIDATION */

    if (fullName) {
        fullName.addEventListener("blur", validateName);
        fullName.addEventListener("input", function () {
            clearError(fullName);
        });
    }

    if (email) {
        email.addEventListener("blur", validateEmail);
        email.addEventListener("input", function () {
            clearError(email);
        });
    }

    if (identifier) {
        identifier.addEventListener("blur", validateIdentifier);
        identifier.addEventListener("input", function () {
            clearError(identifier);
        });
    }

    if (semester) {
        semester.addEventListener("blur", validateSemester);
        semester.addEventListener("input", function () {
            clearError(semester);
        });
    }

    if (section) {
        section.addEventListener("blur", validateSection);
        section.addEventListener("input", function () {
            clearError(section);
        });
    }

    if (password) {
        password.addEventListener("blur", validatePassword);
        password.addEventListener("input", function () {
            clearError(password);
        });
    }

    if (confirmPassword) {
        confirmPassword.addEventListener("blur", validateConfirmPassword);
        confirmPassword.addEventListener("input", function () {
            clearError(confirmPassword);
        });
    }


    /* FORM SUBMISSION */

    registerForm.addEventListener("submit", function (event) {
        alert("Submit event is working!");
        event.preventDefault();

        const nameValid = validateName();
        const emailValid = validateEmail();
        const identifierValid = validateIdentifier();
        const semesterValid = validateSemester();
        const sectionValid = validateSection();
        const passwordValid = validatePassword();
        const confirmValid = validateConfirmPassword();
        const termsValid = validateTerms();

        const formValid =
            nameValid &&
            emailValid &&
            identifierValid &&
            semesterValid &&
            sectionValid &&
            passwordValid &&
            confirmValid &&
            termsValid;
        console.log({
            nameValid,
            emailValid,
            identifierValid,
            semesterValid,
            sectionValid,
            passwordValid,
            confirmValid,
            termsValid,
            formValid
        });
        if (!formValid) {
            alert("Validation failed. Please check all fields and Terms checkbox.");
            return;
        }

        // Always submit as Student
        if (roleInput) {
            roleInput.value = "student";
        }

        // Prevent multiple clicks
        if (registerSubmit) {
            registerSubmit.disabled = true;
            registerSubmit.innerHTML = "Registering...";
        }

        // Submit directly to student_register.php
        HTMLFormElement.prototype.submit.call(registerForm);

    });

});


/* =========================================================
   TEACHER LOGIN PAGE
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const loginForm = document.getElementById("teacherLoginForm");

    if (!loginForm) return;

    const loginId = document.getElementById("loginId");
    const password = document.getElementById("loginPassword");
    const message = document.getElementById("teacherLoginMessage");
    const forgotPasswordLink = document.getElementById("forgotPasswordLink");

    function showLoginMessage(text, type) {

        if (!message) return;

        message.textContent = text;
        message.className = "teacher-login-message " + type;
    }

    if (loginId) {
        loginId.addEventListener("input", function () {
            loginId.classList.remove("input-error");
            showLoginMessage("", "");
        });
    }

    if (password) {
        password.addEventListener("input", function () {
            password.classList.remove("input-error");
            showLoginMessage("", "");
        });
    }

    loginForm.addEventListener("submit", function (event) {

        event.preventDefault();

        showLoginMessage("", "");

        if (loginId) loginId.classList.remove("input-error");
        if (password) password.classList.remove("input-error");

        const enteredLoginId = loginId ? loginId.value.trim() : "";
        const enteredPassword = password ? password.value : "";

        if (enteredLoginId === "") {

            if (loginId) {
                loginId.classList.add("input-error");
                loginId.focus();
            }

            showLoginMessage(
                "Please enter your email address or employee ID.",
                "error"
            );

            return;
        }

        if (enteredPassword.trim() === "") {

            if (password) {
                password.classList.add("input-error");
                password.focus();
            }

            showLoginMessage("Please enter your password.", "error");
            return;
        }

        HTMLFormElement.prototype.submit.call(loginForm);
    });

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


/* =========================================================
   TEACHER AND STUDENT DASHBOARD INTERACTIONS
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const profileButton =
        document.getElementById("teacherProfileButton") ||
        document.getElementById("studentProfileButton");

    const profileDropdown =
        document.getElementById("teacherProfileDropdown") ||
        document.getElementById("studentProfileDropdown");

    const notificationButton =
        document.getElementById("notificationButton");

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

    if (notificationButton) {

        notificationButton.addEventListener("click", function () {
            alert("You have no new notifications.");
        });
    }

});


/* =========================================================
   MY CLASSES PAGE
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const classesGrid = document.getElementById("classesGrid");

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

        if (!classModal) return;

        classModal.classList.add("active");

        if (formMessage) {
            formMessage.textContent = "";
            formMessage.className = "";
        }
    };


    // Close modal
    window.closeClassModal = function () {

        if (!classModal) return;

        classModal.classList.remove("active");
    };


    // Escape HTML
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


    // Load classes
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

            if (totalClasses) {
                totalClasses.textContent = data.total_classes;
            }

            if (totalSubjects) {
                totalSubjects.textContent = data.total_subjects;
            }

            if (totalStudents) {
                totalStudents.textContent = data.total_students;
            }

            renderClasses();

        } catch (error) {

            classesGrid.innerHTML = "";

            if (noClasses) {

                noClasses.style.display = "block";

                const heading = noClasses.querySelector("h3");
                const paragraph = noClasses.querySelector("p");

                if (heading) heading.textContent = "Unable to Load Classes";
                if (paragraph) paragraph.textContent = error.message;
            }

            if (classCount) {
                classCount.textContent = "Please try again";
            }
        }
    }


    // Display class cards
    function renderClasses() {

        const searchTerm = searchInput
            ? searchInput.value.trim().toLowerCase()
            : "";

        const selectedSemester = semesterFilter
            ? semesterFilter.value
            : "";

        const selectedSection = sectionFilter
            ? sectionFilter.value
            : "";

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

        if (classCount) {
            classCount.textContent =
                `${filteredClasses.length} ${filteredClasses.length === 1 ? "class" : "classes"}`;
        }

        if (filteredClasses.length === 0) {

            classesGrid.innerHTML = "";

            if (noClasses) {

                noClasses.style.display = "block";

                const heading = noClasses.querySelector("h3");
                const paragraph = noClasses.querySelector("p");

                if (heading) heading.textContent = "No Classes Found";

                if (paragraph) {
                    paragraph.textContent =
                        "Create a new class or change your search filters.";
                }
            }

            return;
        }

        if (noClasses) {
            noClasses.style.display = "none";
        }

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
    if (searchInput) {
        searchInput.addEventListener("input", renderClasses);
    }

    if (semesterFilter) {
        semesterFilter.addEventListener("change", renderClasses);
    }

    if (sectionFilter) {
        sectionFilter.addEventListener("change", renderClasses);
    }


    // Create class
    if (createClassForm) {

        createClassForm.addEventListener("submit", async function (event) {

            event.preventDefault();

            if (formMessage) {
                formMessage.textContent = "";
                formMessage.className = "";
            }

            const formData = new FormData(createClassForm);
            const data = Object.fromEntries(formData.entries());

            const submitButton = createClassForm.querySelector(
                'button[type="submit"]'
            );

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = "Creating...";
            }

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

                if (formMessage) {
                    formMessage.textContent = result.message;
                    formMessage.className = "success";
                }

                createClassForm.reset();

                await loadClasses();

                setTimeout(function () {
                    window.closeClassModal();
                }, 700);

            } catch (error) {

                if (formMessage) {
                    formMessage.textContent = error.message;
                    formMessage.className = "error";
                }

            } finally {

                if (submitButton) {

                    submitButton.disabled = false;

                    submitButton.innerHTML =
                        '<i class="fa-solid fa-plus"></i> Create Class';
                }
            }
        });
    }


    // Close modal by clicking outside
    if (classModal) {

        classModal.addEventListener("click", function (event) {

            if (event.target === classModal) {
                window.closeClassModal();
            }
        });
    }


    // Close modal using Escape key
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {
            window.closeClassModal();
        }
    });


    // Class action buttons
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


/* =========================================================
   STUDENT MANAGEMENT SYSTEM
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("studentSearch");
    const semesterFilter = document.getElementById("semesterFilter");
    const sectionFilter = document.getElementById("sectionFilter");
    const studentsTable = document.getElementById("studentsTable");


    /* SEARCH AND FILTER STUDENTS */

    function filterStudents() {

        if (!studentsTable) return;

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

            if (!row.dataset.semester && !row.dataset.section) {
                return;
            }

            const rowText = row.textContent.toLowerCase();

            const rowSemester =
                (row.dataset.semester || "").toLowerCase();

            const rowSection =
                (row.dataset.section || "").toLowerCase();

            const matchesSearch = rowText.includes(searchText);

            const matchesSemester =
                selectedSemester === "" ||
                rowSemester === selectedSemester;

            const matchesSection =
                selectedSection === "" ||
                rowSection === selectedSection;

            row.style.display =
                matchesSearch && matchesSemester && matchesSection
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


    /* CONFIRM STUDENT DELETION */

    const deleteForms =
        document.querySelectorAll(".student-delete-form");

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


    /* ADD STUDENT PASSWORD VALIDATION */

    const studentForm = document.getElementById("addStudentForm");

    if (studentForm) {

        studentForm.addEventListener("submit", function (event) {

            const passwordInput =
                document.getElementById("password");

            const confirmPasswordInput =
                document.getElementById("confirm_password");

            if (!passwordInput || !confirmPasswordInput) {
                return;
            }

            if (passwordInput.value.length < 8) {

                event.preventDefault();

                alert("Password must contain at least 8 characters.");

                passwordInput.focus();

                return;
            }

            if (passwordInput.value !== confirmPasswordInput.value) {

                event.preventDefault();

                alert("Passwords do not match.");

                confirmPasswordInput.focus();
            }
        });
    }

});

/* =========================================================
   STUDENT ATTENDANCE HISTORY FILTERS
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const dateFilter = document.getElementById("attendanceDate");
    const subjectFilter = document.getElementById("attendanceSubject");
    const statusFilter = document.getElementById("attendanceFilter");
    const clearButton = document.getElementById("clearAttendanceFilters");

    const attendanceTable = document.getElementById("attendanceHistoryTable");
    const recordCount = document.getElementById("attendanceRecordCount");
    const noMatch = document.getElementById("noAttendanceMatch");

    // Run only on Student Attendance page
    if (
        !dateFilter ||
        !subjectFilter ||
        !statusFilter ||
        !clearButton ||
        !attendanceTable
    ) {
        return;
    }

    function filterAttendance() {

        const selectedDate = dateFilter.value;
        const selectedSubject = subjectFilter.value;
        const selectedStatus = statusFilter.value;

        const rows = attendanceTable.querySelectorAll(
            "tbody tr[data-date]"
        );

        let visibleCount = 0;

        rows.forEach(function (row) {

            const dateMatch =
                !selectedDate ||
                row.dataset.date === selectedDate;

            const subjectMatch =
                selectedSubject === "all" ||
                row.dataset.subject === selectedSubject;

            const statusMatch =
                selectedStatus === "all" ||
                row.dataset.status === selectedStatus;

            const showRow =
                dateMatch && subjectMatch && statusMatch;

            row.style.display = showRow ? "" : "none";

            if (showRow) {
                visibleCount++;
            }
        });

        // Update visible record count
        if (recordCount) {
            recordCount.textContent =
                visibleCount +
                (visibleCount === 1 ? " Record" : " Records");
        }

        // Show message when filters have no matching records
        if (noMatch) {
            noMatch.style.display =
                rows.length > 0 && visibleCount === 0 ? "" : "none";
        }
    }

    // Apply filters
    dateFilter.addEventListener("change", filterAttendance);
    subjectFilter.addEventListener("change", filterAttendance);
    statusFilter.addEventListener("change", filterAttendance);

    // Clear all filters
    clearButton.addEventListener("click", function () {

        dateFilter.value = "";
        subjectFilter.value = "all";
        statusFilter.value = "all";

        filterAttendance();
    });

});
/* STUDENT PROFILE PICTURE PREVIEW */

document.addEventListener("DOMContentLoaded", function () {

    const input = document.getElementById("profilePictureInput");
    const avatar = document.getElementById("profileAvatar");
    const uploadButton = document.getElementById("uploadPictureButton");

    console.log("Profile picture elements:", input, avatar, uploadButton);

    if (!input || !avatar || !uploadButton) return;

    input.onchange = function () {

        const file = input.files[0];

        if (!file) return;

        if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
            alert("Please select JPG, PNG or WEBP image.");
            input.value = "";
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert("Image must be below 2 MB.");
            input.value = "";
            return;
        }

        const reader = new FileReader();

        reader.onload = function () {
            avatar.innerHTML = "";

            const img = document.createElement("img");
            img.src = reader.result;
            img.alt = "Profile Preview";

            avatar.appendChild(img);
        };

        reader.readAsDataURL(file);
        uploadButton.disabled = false;
    };

});
// STUDENT SIGNATURE PREVIEW
document.addEventListener("DOMContentLoaded", function () {
    const signatureInput = document.getElementById("signatureInput");
    const signaturePreview = document.getElementById("signaturePreview");
    const uploadSignatureButton = document.getElementById("uploadSignatureButton");

    if (!signatureInput || !signaturePreview || !uploadSignatureButton) {
        return;
    }

    signatureInput.addEventListener("change", function () {
        const file = this.files[0];

        if (!file) {
            uploadSignatureButton.disabled = true;
            return;
        }

        const allowedTypes = ["image/jpeg", "image/png"];

        if (!allowedTypes.includes(file.type)) {
            alert("Please select a JPG or PNG signature image.");
            this.value = "";
            uploadSignatureButton.disabled = true;
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert("Signature image must be smaller than 2 MB.");
            this.value = "";
            uploadSignatureButton.disabled = true;
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            signaturePreview.innerHTML = "";

            const image = document.createElement("img");
            image.src = event.target.result;
            image.alt = "Signature Preview";

            signaturePreview.appendChild(image);
        };

        reader.readAsDataURL(file);
        uploadSignatureButton.disabled = false;
    });
});
// CHANGE PASSWORD: SHOW/HIDE + STRENGTH
document.addEventListener("DOMContentLoaded", function () {

    const currentPassword = document.getElementById("currentPassword");
    const newPassword = document.getElementById("newPassword");
    const confirmPassword = document.getElementById("confirmPassword");

    if (!currentPassword || !newPassword || !confirmPassword) return;

    [currentPassword, newPassword, confirmPassword].forEach(function (input) {
        const wrapper = document.createElement("div");
        wrapper.style.position = "relative";

        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const toggle = document.createElement("button");
        toggle.type = "button";
        toggle.textContent = "Show";
        toggle.style.position = "absolute";
        toggle.style.right = "10px";
        toggle.style.top = "50%";
        toggle.style.transform = "translateY(-50%)";
        toggle.style.border = "none";
        toggle.style.background = "transparent";
        toggle.style.cursor = "pointer";

        toggle.addEventListener("click", function () {
            input.type = input.type === "password" ? "text" : "password";
            toggle.textContent = input.type === "password" ? "Show" : "Hide";
        });

        wrapper.appendChild(toggle);
    });

    const strengthText = document.createElement("small");
    strengthText.style.display = "block";
    strengthText.style.marginTop = "7px";
    newPassword.parentNode.appendChild(strengthText);

    newPassword.addEventListener("input", function () {
        const value = newPassword.value;
        let score = 0;

        if (value.length >= 8) score++;
        if (/[A-Z]/.test(value)) score++;
        if (/[a-z]/.test(value)) score++;
        if (/[0-9]/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;

        const labels = ["Very Weak", "Weak", "Fair", "Good", "Strong", "Strong"];
        strengthText.textContent = "Password Strength: " + labels[score];
    });

    const matchText = document.createElement("small");
    matchText.style.display = "block";
    matchText.style.marginTop = "7px";
    confirmPassword.parentNode.appendChild(matchText);

    confirmPassword.addEventListener("input", function () {
        if (confirmPassword.value === "") {
            matchText.textContent = "";
        } else if (confirmPassword.value === newPassword.value) {
            matchText.textContent = "Passwords match.";
        } else {
            matchText.textContent = "Passwords do not match.";
        }
    });

});/* =========================================================
   STUDENT NOTICE PAGE
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const page = document.querySelector(".notice-page");

    if (!page) return;

    const config = window.studentNoticeConfig || {
        dates: [],
        storageKey: "cms_student_read_notices"
    };

    const grid = document.getElementById("noticeCalendarGrid");
    const monthTitle = document.getElementById("noticeMonthTitle");
    const monthEvents = document.getElementById("noticeMonthEvents");
    const searchInput = document.getElementById("searchInput");
    const dateStatus = document.getElementById("noticeDateFilterStatus");
    const emptyState = document.getElementById("noticeEmptyState");

    const noticeCards = Array.from(
        document.querySelectorAll(".notice-item")
    );

    const noticeDates = new Set(
        Array.isArray(config.dates) ? config.dates : []
    );

    let activeFilter = "all";
    let selectedDate = "";

    let currentMonth = new Date();

    currentMonth = new Date(
        currentMonth.getFullYear(),
        currentMonth.getMonth(),
        1
    );

    let readIds = [];

    try {

        const saved = JSON.parse(
            localStorage.getItem(config.storageKey) || "[]"
        );

        readIds = Array.isArray(saved)
            ? saved.map(String)
            : [];

    } catch (error) {

        readIds = [];

    }

    /* SAVE READ STATUS */

    function saveReadIds() {

        try {

            localStorage.setItem(
                config.storageKey,
                JSON.stringify(readIds)
            );

        } catch (error) {

            // Storage may be disabled.

        }

    }

    /* UPDATE READ STATUS UI */

    function updateReadUI() {

        let unread = 0;

        noticeCards.forEach(card => {

            const id = String(card.dataset.noticeId);

            const isRead = readIds.includes(id);

            const button = card.querySelector("[data-read-toggle]");

            card.classList.toggle("is-read", isRead);

            if (button) {

                button.classList.toggle("is-read", isRead);

                button.textContent = isRead
                    ? "✓ Read"
                    : "Mark as read";

                button.setAttribute(
                    "aria-pressed",
                    isRead ? "true" : "false"
                );

            }

            if (!isRead) {
                unread++;
            }

        });

        const unreadCount = document.getElementById(
            "unreadNoticeCount"
        );

        if (unreadCount) {
            unreadCount.textContent = unread;
        }

    }

    /* SEARCH + FILTER + DATE FILTER */

    function applyNoticeFilters() {

        const term = (
            searchInput.value || ""
        ).trim().toLocaleLowerCase();

        let visibleCount = 0;

        noticeCards.forEach(card => {

            const id = String(card.dataset.noticeId);

            const isRead = readIds.includes(id);

            const textMatch = card.textContent
                .toLocaleLowerCase()
                .includes(term);

            const readMatch =
                activeFilter === "all" ||
                (activeFilter === "read" && isRead) ||
                (activeFilter === "unread" && !isRead);

            const dateMatch =
                !selectedDate ||
                card.dataset.noticeDate === selectedDate;

            const visible =
                textMatch &&
                readMatch &&
                dateMatch;

            card.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });

        emptyState.hidden = visibleCount !== 0;

        if (selectedDate) {

            const date = new Date(
                selectedDate + "T00:00:00"
            );

            dateStatus.textContent =
                "Showing notices published on " +
                date.toLocaleDateString(undefined, {
                    day: "numeric",
                    month: "short",
                    year: "numeric"
                });

        } else {

            dateStatus.textContent =
                "Showing " +
                (
                    activeFilter === "all"
                        ? "all"
                        : activeFilter
                ) +
                " notices";

        }

    }

    /* MONTH EVENTS */

    function renderMonthEvents() {

        const year = currentMonth.getFullYear();
        const month = currentMonth.getMonth();

        const monthCards = noticeCards.filter(card => {

            const date = card.dataset.noticeDate;

            return date &&
                date.startsWith(
                    year + "-" +
                    String(month + 1).padStart(2, "0")
                );

        });

        monthCards.sort((a, b) => {

            return a.dataset.noticeDate.localeCompare(
                b.dataset.noticeDate
            );

        });

        monthEvents.replaceChildren();

        if (!monthCards.length) {

            const empty = document.createElement("p");

            empty.className = "notice-month-no-events";

            empty.textContent =
                "No notices were published this month.";

            monthEvents.appendChild(empty);

            return;

        }

        monthCards.forEach(card => {

            const item = document.createElement("div");

            item.className = "notice-month-event";

            const date = document.createElement("strong");

            date.textContent = new Date(
                card.dataset.noticeDate + "T00:00:00"
            ).toLocaleDateString(undefined, {
                day: "numeric",
                month: "short"
            });

            const title = document.createElement("span");

            title.textContent =
                card.querySelector("h3")?.textContent || "Notice";

            item.append(date, title);

            monthEvents.appendChild(item);

        });

    }

    /* RENDER CALENDAR */

    function renderCalendar() {

        const year = currentMonth.getFullYear();
        const month = currentMonth.getMonth();

        monthTitle.textContent = currentMonth.toLocaleDateString(
            undefined,
            {
                month: "long",
                year: "numeric"
            }
        );

        grid.replaceChildren();

        const weekdays = [
            "SUN",
            "MON",
            "TUE",
            "WED",
            "THU",
            "FRI",
            "SAT"
        ];

        weekdays.forEach(day => {

            const label = document.createElement("span");

            label.className = "notice-day-name";

            label.textContent = day;

            grid.appendChild(label);

        });

        const firstDay = new Date(
            year,
            month,
            1
        ).getDay();

        const daysInMonth = new Date(
            year,
            month + 1,
            0
        ).getDate();

        const previousMonthDays = new Date(
            year,
            month,
            0
        ).getDate();

        const today = new Date();

        const todayKey = [
            today.getFullYear(),
            String(today.getMonth() + 1).padStart(2, "0"),
            String(today.getDate()).padStart(2, "0")
        ].join("-");

        for (let i = 0; i < 42; i++) {

            let dayNumber = i - firstDay + 1;

            let cellDate;
            let muted = false;

            if (dayNumber < 1) {

                cellDate = new Date(
                    year,
                    month - 1,
                    previousMonthDays + dayNumber
                );

                muted = true;

            } else if (dayNumber > daysInMonth) {

                cellDate = new Date(
                    year,
                    month + 1,
                    dayNumber - daysInMonth
                );

                muted = true;

            } else {

                cellDate = new Date(
                    year,
                    month,
                    dayNumber
                );

            }

            const key = [
                cellDate.getFullYear(),
                String(cellDate.getMonth() + 1).padStart(2, "0"),
                String(cellDate.getDate()).padStart(2, "0")
            ].join("-");

            const button = document.createElement("button");

            button.type = "button";

            button.className = "notice-calendar-day";

            button.textContent = String(
                cellDate.getDate()
            );

            button.setAttribute(
                "aria-label",
                cellDate.toLocaleDateString(undefined, {
                    day: "numeric",
                    month: "long",
                    year: "numeric"
                })
            );

            if (muted) {
                button.classList.add("is-muted");
            }

            if (key === todayKey) {
                button.classList.add("is-today");
            }

            if (key === selectedDate) {
                button.classList.add("is-selected");
            }

            if (noticeDates.has(key)) {
                button.classList.add("has-notice");
            }

            button.addEventListener("click", function () {

                selectedDate = key;

                currentMonth = new Date(
                    cellDate.getFullYear(),
                    cellDate.getMonth(),
                    1
                );

                renderCalendar();

                applyNoticeFilters();

            });

            grid.appendChild(button);

        }

        renderMonthEvents();

    }

    /* PREVIOUS MONTH */

    document.getElementById(
        "prevNoticeMonth"
    ).addEventListener("click", function () {

        currentMonth = new Date(
            currentMonth.getFullYear(),
            currentMonth.getMonth() - 1,
            1
        );

        renderCalendar();

    });

    /* NEXT MONTH */

    document.getElementById(
        "nextNoticeMonth"
    ).addEventListener("click", function () {

        currentMonth = new Date(
            currentMonth.getFullYear(),
            currentMonth.getMonth() + 1,
            1
        );

        renderCalendar();

    });

    /* CLEAR DATE FILTER */

    document.getElementById(
        "clearDateFilter"
    ).addEventListener("click", function () {

        selectedDate = "";

        renderCalendar();

        applyNoticeFilters();

    });

    /* SEARCH */

    searchInput.addEventListener(
        "input",
        applyNoticeFilters
    );

    /* READ / UNREAD FILTER */

    document.querySelectorAll(
        "[data-notice-filter]"
    ).forEach(button => {

        button.addEventListener("click", function () {

            activeFilter = button.dataset.noticeFilter;

            document.querySelectorAll(
                "[data-notice-filter]"
            ).forEach(tab => {

                const active = tab === button;

                tab.classList.toggle(
                    "active",
                    active
                );

                tab.setAttribute(
                    "aria-pressed",
                    active ? "true" : "false"
                );

            });

            applyNoticeFilters();

        });

    });

    /* MARK AS READ */

    noticeCards.forEach(card => {

        const button = card.querySelector(
            "[data-read-toggle]"
        );

        if (!button) return;

        button.addEventListener("click", function () {

            const id = String(
                card.dataset.noticeId
            );

            readIds = readIds.includes(id)
                ? readIds.filter(item => item !== id)
                : [...readIds, id];

            saveReadIds();

            updateReadUI();

            applyNoticeFilters();

        });

    });

    /* INITIALIZE */

    updateReadUI();

    renderCalendar();

    applyNoticeFilters();

});


/* =========================================================
   STUDENT ASSIGNMENTS PAGE
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const table = document.getElementById("asgTable");

    // Run only on Student Assignments page
    if (!table) return;

    const searchInput = document.getElementById("asgSearch");
    const subjectFilter = document.getElementById("asgSubject");
    const statusFilter = document.getElementById("asgStatus");
    const sortSelect = document.getElementById("asgSort");
    const clearButton = document.getElementById("asgClear");
    const recordCount = document.getElementById("asgRecordCount");
    const noMatch = document.getElementById("asgNoMatch");

    const tbody = table.querySelector("tbody");
    const rows = Array.from(tbody.querySelectorAll("tr[data-asg-row]"));


    /* SEARCH, FILTER AND SORT */

    function compare(a, b) {
        return a < b ? -1 : a > b ? 1 : 0;
    }

    function deadlineValue(row) {
        // Assignments without a deadline always go last
        return row.dataset.deadline === ""
            ? Number.MAX_SAFE_INTEGER
            : Number(row.dataset.deadline);
    }

    const comparators = {
        "deadline-asc": function (a, b) {
            return compare(deadlineValue(a), deadlineValue(b));
        },
        "deadline-desc": function (a, b) {
            const aEmpty = a.dataset.deadline === "";
            const bEmpty = b.dataset.deadline === "";

            if (aEmpty !== bEmpty) return aEmpty ? 1 : -1;

            return compare(deadlineValue(b), deadlineValue(a));
        },
        "posted-desc": function (a, b) {
            return compare(
                Number(b.dataset.posted),
                Number(a.dataset.posted)
            );
        },
        "title-asc": function (a, b) {
            return compare(
                a.dataset.title.toLowerCase(),
                b.dataset.title.toLowerCase()
            );
        },
        "subject-asc": function (a, b) {
            return compare(
                a.dataset.subject.toLowerCase(),
                b.dataset.subject.toLowerCase()
            );
        }
    };

    function updateAssignments() {

        const searchText = searchInput
            ? searchInput.value.trim().toLowerCase()
            : "";

        const selectedSubject = subjectFilter ? subjectFilter.value : "all";
        const selectedStatus = statusFilter ? statusFilter.value : "all";
        const sortType = sortSelect ? sortSelect.value : "deadline-asc";

        // Sort rows
        const sortedRows = rows.slice().sort(
            comparators[sortType] || comparators["deadline-asc"]
        );

        let visibleCount = 0;

        sortedRows.forEach(function (row) {

            const searchMatch =
                searchText === "" ||
                (row.dataset.search || "").toLowerCase().includes(searchText);

            const subjectMatch =
                selectedSubject === "all" ||
                row.dataset.subject === selectedSubject;

            const statusMatch =
                selectedStatus === "all" ||
                row.dataset.status === selectedStatus;

            const showRow = searchMatch && subjectMatch && statusMatch;

            row.style.display = showRow ? "" : "none";

            if (showRow) visibleCount++;

            // Keep the "no match" row at the end
            tbody.insertBefore(row, noMatch);
        });

        if (recordCount) {
            recordCount.textContent =
                visibleCount + (visibleCount === 1 ? " Record" : " Records");
        }

        if (noMatch) {
            noMatch.style.display =
                rows.length > 0 && visibleCount === 0 ? "" : "none";
        }
    }

    if (searchInput) searchInput.addEventListener("input", updateAssignments);
    if (subjectFilter) subjectFilter.addEventListener("change", updateAssignments);
    if (statusFilter) statusFilter.addEventListener("change", updateAssignments);
    if (sortSelect) sortSelect.addEventListener("change", updateAssignments);

    if (clearButton) {
        clearButton.addEventListener("click", function () {

            if (searchInput) searchInput.value = "";
            if (subjectFilter) subjectFilter.value = "all";
            if (statusFilter) statusFilter.value = "all";
            if (sortSelect) sortSelect.value = "deadline-asc";

            updateAssignments();
        });
    }


    /* ASSIGNMENT DETAIL MODAL */

    let lastFocusedElement = null;

    function closeAssignmentModals() {

        const openModals = document.querySelectorAll(".asg-modal:not([hidden])");

        if (openModals.length === 0) return;

        openModals.forEach(function (modal) {
            modal.hidden = true;
        });

        document.body.classList.remove("asg-modal-open");

        if (lastFocusedElement && document.contains(lastFocusedElement)) {
            lastFocusedElement.focus();
        }

        lastFocusedElement = null;
    }

    function openAssignmentModal(id) {

        const modal = document.getElementById("asgModal-" + id);

        if (!modal) return;

        closeAssignmentModals();

        lastFocusedElement = document.activeElement;

        modal.hidden = false;
        document.body.classList.add("asg-modal-open");

        const closeButton = modal.querySelector(".asg-modal-close");

        if (closeButton) closeButton.focus();
    }

    document.addEventListener("click", function (event) {

        const openTrigger = event.target.closest("[data-asg-open]");

        if (openTrigger) {
            openAssignmentModal(openTrigger.dataset.asgOpen);
            return;
        }

        if (event.target.closest("[data-asg-close]")) {
            closeAssignmentModals();
            return;
        }

        // Click on the dark background closes the modal
        if (event.target.classList.contains("asg-modal")) {
            closeAssignmentModals();
            return;
        }

        const dismissButton = event.target.closest("[data-asg-dismiss]");

        if (dismissButton && dismissButton.parentElement) {
            dismissButton.parentElement.remove();
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeAssignmentModals();
        }
    });

    // Open directly from a link, for example assignments.php?view=3
    const viewId = new URLSearchParams(window.location.search).get("view");

    if (viewId && /^\d+$/.test(viewId)) {
        openAssignmentModal(viewId);
    }


    /* SUBMISSION FORM VALIDATION */

    const allowedExtensions = [
        "pdf", "doc", "docx", "ppt", "pptx",
        "txt", "zip", "jpg", "jpeg", "png"
    ];
    const maxFileSize = 5 * 1024 * 1024;

    document.querySelectorAll(".asg-submit-form").forEach(function (form) {

        const textArea = form.querySelector("textarea");
        const fileInput = form.querySelector('input[type="file"]');
        const fileName = form.querySelector(".asg-file-name");
        const errorBox = form.querySelector(".asg-form-error");
        const hasExisting = form.querySelector('input[name="has_existing"]');
        const submitButton = form.querySelector('button[type="submit"]');

        function showError(message) {

            if (!errorBox) return;

            errorBox.textContent = message;
            errorBox.hidden = message === "";
        }

        function checkFile() {

            if (!fileInput || fileInput.files.length === 0) {

                if (fileName) fileName.textContent = fileName.dataset.default || "No file chosen";

                return true;
            }

            const file = fileInput.files[0];
            const extension = file.name.split(".").pop().toLowerCase();

            if (!allowedExtensions.includes(extension)) {

                showError("Invalid file type. Allowed: PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP, JPG, PNG.");
                fileInput.value = "";

                if (fileName) fileName.textContent = fileName.dataset.default || "No file chosen";

                return false;
            }

            if (file.size > maxFileSize) {

                showError("File is too large (maximum 5 MB).");
                fileInput.value = "";

                if (fileName) fileName.textContent = fileName.dataset.default || "No file chosen";

                return false;
            }

            showError("");

            if (fileName) {
                fileName.textContent =
                    file.name + " (" + (file.size / 1024).toFixed(0) + " KB)";
            }

            return true;
        }

        if (fileInput) fileInput.addEventListener("change", checkFile);

        if (textArea) {
            textArea.addEventListener("input", function () {
                showError("");
            });
        }

        form.addEventListener("submit", function (event) {

            const hasText = textArea && textArea.value.trim() !== "";
            const hasNewFile = fileInput && fileInput.files.length > 0;
            const hasOldFile = hasExisting && hasExisting.value === "1";

            if (!checkFile()) {
                event.preventDefault();
                return;
            }

            if (!hasText && !hasNewFile && !hasOldFile) {

                event.preventDefault();

                showError("Please write your answer or attach a file.");

                if (textArea) textArea.focus();

                return;
            }

            // Prevent double submission
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = "Submitting...";
            }
        });
    });


    /* INITIALIZE */

    updateAssignments();

});


/* =========================================================
   STUDENT ASSIGNMENTS - OVERALL TRACKING CHART
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {

    const canvas = document.getElementById("asgStatusChart");
    const config = window.asgChartConfig;

    // Run only on Student Assignments page
    if (!canvas || !config || typeof Chart === "undefined") return;

    // Text shown in the middle of the doughnut
    const centerTextPlugin = {
        id: "asgCenterText",
        afterDraw: function (chart) {

            const area = chart.chartArea;
            const ctx = chart.ctx;
            const x = (area.left + area.right) / 2;
            const y = (area.top + area.bottom) / 2;

            ctx.save();
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";

            ctx.fillStyle = "#263653";
            ctx.font = "700 30px 'Segoe UI', Arial, sans-serif";
            ctx.fillText(config.rate + "%", x, y - 10);

            ctx.fillStyle = "#8791a3";
            ctx.font = "12px 'Segoe UI', Arial, sans-serif";
            ctx.fillText("Submitted", x, y + 16);

            ctx.restore();
        }
    };

    new Chart(canvas, {
        type: "doughnut",
        data: {
            labels: config.labels,
            datasets: [{
                data: config.values,
                backgroundColor: config.colors,
                borderColor: "#ffffff",
                borderWidth: 3,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "68%",
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function (context) {

                            const value = context.parsed;
                            const percent = config.total > 0
                                ? Math.round((value / config.total) * 100)
                                : 0;

                            return " " + context.label + ": " +
                                value + " (" + percent + "%)";
                        }
                    }
                }
            }
        },
        plugins: [centerTextPlugin]
    });

});
/* ================= STUDENT GRADE PAGE ================= */

document.addEventListener("DOMContentLoaded", function () {
    const gradeTable = document.getElementById("gradeTable");
    const gradeSearch = document.getElementById("gradeSearch");
    const gradeSort = document.getElementById("gradeSort");

    if (gradeTable) {
        const tbody = gradeTable.querySelector("tbody");

        function filterAndSortGrades() {
            const searchText = gradeSearch
                ? gradeSearch.value.trim().toLowerCase()
                : "";

            const sortValue = gradeSort ? gradeSort.value : "default";

            const rows = Array.from(tbody.querySelectorAll("tr"))
                .filter(row => row.dataset.subject !== undefined);

            rows.forEach(row => {
                const subject = row.dataset.subject || "";
                const className = row.dataset.class || "";

                row.style.display =
                    subject.includes(searchText) ||
                    className.includes(searchText)
                        ? ""
                        : "none";
            });

            const visibleRows = rows.filter(
                row => row.style.display !== "none"
            );

            visibleRows.sort(function (a, b) {
                const percentageA = Number(a.dataset.percentage);
                const percentageB = Number(b.dataset.percentage);

                if (sortValue === "high") {
                    return percentageB - percentageA;
                }

                if (sortValue === "low") {
                    return percentageA - percentageB;
                }

                if (sortValue === "subject") {
                    return (a.dataset.subject || "").localeCompare(
                        b.dataset.subject || ""
                    );
                }

                return 0;
            });

            visibleRows.forEach(row => tbody.appendChild(row));
        }

        if (gradeSearch) {
            gradeSearch.addEventListener("input", filterAndSortGrades);
        }

        if (gradeSort) {
            gradeSort.addEventListener("change", filterAndSortGrades);
        }
    }

    const calculateButton = document.getElementById(
        "gradeCalculateButton"
    );

    if (calculateButton) {
        calculateButton.addEventListener("click", function () {
            const targetInput = document.getElementById("gradeTarget");
            const fullMarksInput = document.getElementById("gradeFullMarks");
            const result = document.getElementById("gradeCalculatorResult");

            const target = Number(targetInput.value);
            const fullMarks = Number(fullMarksInput.value);

            if (
                !Number.isFinite(target) ||
                !Number.isFinite(fullMarks) ||
                target < 0 ||
                target > 100 ||
                fullMarks <= 0
            ) {
                result.textContent =
                    "Please enter a target between 0 and 100 and valid full marks.";
                return;
            }

            const requiredMarks = (target / 100) * fullMarks;

            result.textContent =
                "You need " +
                requiredMarks.toFixed(2) +
                " marks out of " +
                fullMarks.toFixed(2) +
                " to reach " +
                target.toFixed(2) +
                "%.";
        });
    }
});

/* =====================================
   EDITABLE REPORT CARD PREVIEW
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    const overlay = document.getElementById("gradeReportOverlay");
    const showButton = document.getElementById("gradePreviewButton");
    const printButton = document.getElementById("gradePrintButton");
    const closeButton = document.getElementById("gradeReportClose");
    const closeBottom = document.getElementById("gradeReportCloseBottom");
    const printNow = document.getElementById("gradeReportPrintNow");
    const addSubject = document.getElementById("reportAddSubject");
    const tableBody = document.querySelector("#reportMarksTable tbody");

    if (!overlay) return;

    function openReportCard() {
        overlay.classList.add("show");
        document.body.style.overflow = "hidden";
    }

    function closeReportCard() {
        overlay.classList.remove("show");
        document.body.style.overflow = "";
    }

    if (showButton) {
        showButton.addEventListener("click", openReportCard);
    }

    // Print button first opens preview for editing.
    if (printButton) {
        printButton.addEventListener("click", openReportCard);
    }

    if (closeButton) {
        closeButton.addEventListener("click", closeReportCard);
    }

    if (closeBottom) {
        closeBottom.addEventListener("click", closeReportCard);
    }

    // Close when clicking outside the paper.
    overlay.addEventListener("click", function (event) {
        if (event.target === overlay) {
            closeReportCard();
        }
    });

    // Add another editable subject row.
    if (addSubject && tableBody) {
        addSubject.addEventListener("click", function () {

            const rowNumber = tableBody.rows.length + 1;
            const row = document.createElement("tr");

            row.innerHTML = `
                <td>${rowNumber}</td>
                <td contenteditable="true">New Subject</td>
                <td contenteditable="true"></td>
                <td contenteditable="true"></td>
                <td contenteditable="true"></td>
                <td contenteditable="true"></td>
            `;

            tableBody.appendChild(row);
        });
    }

    // Print only the report card.
    if (printNow) {
        printNow.addEventListener("click", function () {

            document.body.classList.add("grade-report-printing");

            window.print();
        });
    }

    window.addEventListener("afterprint", function () {
        document.body.classList.remove("grade-report-printing");
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && overlay.classList.contains("show")) {
            closeReportCard();
        }
    });

});

/* ADMIN PROFILE DROPDOWN */
document.addEventListener("DOMContentLoaded", function () {

    const adminProfileButton =
        document.getElementById("teacherProfileButton");

    const adminProfileDropdown =
        document.getElementById("teacherProfileDropdown");

    if (adminProfileButton && adminProfileDropdown) {

        adminProfileButton.addEventListener("click", function (event) {
            event.stopPropagation();

            adminProfileDropdown.classList.toggle("show");
        });

        document.addEventListener("click", function (event) {

            if (
                !adminProfileButton.contains(event.target) &&
                !adminProfileDropdown.contains(event.target)
            ) {
                adminProfileDropdown.classList.remove("show");
            }

        });
    }

});
/* ADMIN ADD TEACHER FORM */

function toggleTeacherForm() {
    const form = document.getElementById("addTeacherForm");

    if (!form) return;

    form.style.display =
        form.style.display === "none" || form.style.display === ""
            ? "block"
            : "none";
}

/* ================= MANAGE SUBJECTS PAGE ================= */

document.addEventListener("DOMContentLoaded", function () {

    const subjectModal = document.getElementById("subjectModal");
    const subjectViewModal = document.getElementById("subjectViewModal");

    const openSubjectModal = document.getElementById("openSubjectModal");
    const subjectForm = document.getElementById("subjectForm");

    const subjectModalTitle = document.getElementById("subjectModalTitle");
    const subjectId = document.getElementById("subjectId");
    const subjectName = document.getElementById("subjectName");
    const subjectCode = document.getElementById("subjectCode");
    const subjectDescription = document.getElementById("subjectDescription");
    const subjectStream = document.getElementById("subjectStream");
    const subjectSemester = document.getElementById("subjectSemester");

    function openModal(modal) {
        if (modal) {
            modal.classList.add("show");
            document.body.style.overflow = "hidden";
        }
    }

    function closeModal(modal) {
        if (modal) {
            modal.classList.remove("show");
            document.body.style.overflow = "";
        }
    }

    function closeAllSubjectModals() {
        closeModal(subjectModal);
        closeModal(subjectViewModal);
    }

    /* OPEN ADD SUBJECT MODAL */

    if (openSubjectModal) {
        openSubjectModal.addEventListener("click", function () {

            if (subjectForm) {
                subjectForm.reset();
            }

            subjectId.value = "0";
            if (subjectStream) subjectStream.value = "";
            if (subjectSemester) subjectSemester.value = "";
            subjectModalTitle.textContent = "Add New Subject";

            openModal(subjectModal);

            setTimeout(function () {
                subjectName.focus();
            }, 100);
        });
    }

    /* CLOSE MODALS */

    document.querySelectorAll("[data-close-subject-modal]").forEach(function (button) {
        button.addEventListener("click", function () {
            closeAllSubjectModals();
        });
    });

    [subjectModal, subjectViewModal].forEach(function (modal) {
        if (modal) {
            modal.addEventListener("click", function (event) {
                if (event.target === modal) {
                    closeAllSubjectModals();
                }
            });
        }
    });

    /* EDIT SUBJECT */

    document.querySelectorAll("[data-edit-subject]").forEach(function (button) {

        button.addEventListener("click", function () {

            subjectId.value = button.dataset.id || "0";
            subjectName.value = button.dataset.name || "";
            subjectCode.value = button.dataset.code || "";
            if (subjectStream) subjectStream.value = button.dataset.stream || "";
            if (subjectSemester) subjectSemester.value = button.dataset.semester || "";
            subjectDescription.value = button.dataset.description || "";

            subjectModalTitle.textContent = "Edit Subject";

            openModal(subjectModal);

            setTimeout(function () {
                subjectName.focus();
            }, 100);
        });

    });

    /* VIEW SUBJECT */

    document.querySelectorAll("[data-view-subject]").forEach(function (button) {

        button.addEventListener("click", function () {

            document.getElementById("viewSubjectName").textContent =
                button.dataset.name || "—";

            document.getElementById("viewSubjectCode").textContent =
                button.dataset.code || "—";

            document.getElementById("viewSubjectDescription").textContent =
                button.dataset.description || "No description available.";

            document.getElementById("viewSubjectStatus").textContent =
                button.dataset.status || "—";

            openModal(subjectViewModal);
        });

    });

    /* CONFIRM STATUS CHANGE */

    document.querySelectorAll("[data-confirm-status]").forEach(function (button) {

        button.addEventListener("click", function (event) {

            const form = button.closest("form");
            const statusInput = form.querySelector('[name="new_status"]');

            const actionText = statusInput.value === "active"
                ? "activate"
                : "deactivate";

            if (!confirm("Are you sure you want to " + actionText + " this subject?")) {
                event.preventDefault();
            }

        });

    });

    /* CONFIRM DELETE */

    document.querySelectorAll("[data-confirm-delete]").forEach(function (button) {

        button.addEventListener("click", function (event) {

            const confirmed = confirm(
                "Are you sure you want to delete this subject? This action cannot be undone."
            );

            if (!confirmed) {
                event.preventDefault();
            }

        });

    });

    /* ESCAPE KEY CLOSE */

    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {
            closeAllSubjectModals();
        }

    });

});

/* ==========================================
   EDUKERNEL ATTENDANCE MANAGEMENT JAVASCRIPT
========================================== */

document.addEventListener("DOMContentLoaded", function () {

    const table = document.getElementById("attendanceTable");

    // Attendance page ছাড়া অন্য page-এ execute হবে না
    if (!table) return;

    const rows = Array.from(
        table.querySelectorAll("tbody tr[data-search]")
    );

    const search = document.getElementById("attSearch");
    const status = document.getElementById("attStatus");
    const stream = document.getElementById("attStream");
    const fromDate = document.getElementById("attFrom");
    const toDate = document.getElementById("attTo");

    const visibleCount = document.getElementById("attVisibleCount");


    // ======================================
    // FILTER ATTENDANCE
    // ======================================

    function filterAttendance() {

        const keyword = search.value.trim().toLowerCase();

        let visible = 0;

        rows.forEach(function (row) {

            const rowSearch = row.dataset.search || "";
            const rowStatus = row.dataset.status || "";
            const rowStream = row.dataset.stream || "";
            const rowDate = row.dataset.date || "";

            const matchesSearch =
                !keyword || rowSearch.includes(keyword);

            const matchesStatus =
                !status.value || rowStatus === status.value;

            const matchesStream =
                !stream.value || rowStream === stream.value;

            const matchesFrom =
                !fromDate.value || rowDate >= fromDate.value;

            const matchesTo =
                !toDate.value || rowDate <= toDate.value;

            const show =
                matchesSearch &&
                matchesStatus &&
                matchesStream &&
                matchesFrom &&
                matchesTo;

            row.hidden = !show;

            if (show) {
                visible++;
            }

        });

        if (visibleCount) {
            visibleCount.textContent =
                visible + " of " + rows.length + " records shown";
        }

    }


    // ======================================
    // FILTER EVENTS
    // ======================================

    [search, status, stream, fromDate, toDate].forEach(
        function (element) {

            if (!element) return;

            element.addEventListener("input", filterAttendance);
            element.addEventListener("change", filterAttendance);

        }
    );


    // ======================================
    // RESET FILTERS
    // ======================================

    const resetButton = document.getElementById("resetAttFilters");

    if (resetButton) {

        resetButton.addEventListener("click", function () {

            search.value = "";
            status.value = "";
            stream.value = "";
            fromDate.value = "";
            toDate.value = "";

            filterAttendance();

        });

    }


    // ======================================
    // EXPORT CSV
    // ======================================

    const exportButton = document.getElementById("exportAttendance");

    if (exportButton) {

        exportButton.addEventListener("click", function () {

            const visibleRows = rows.filter(function (row) {
                return !row.hidden;
            });

            const headers = Array.from(
                table.querySelectorAll("thead th")
            ).map(function (th) {
                return th.innerText.trim();
            });

            const csvData = [headers];

            visibleRows.forEach(function (row) {

                const columns = Array.from(
                    row.querySelectorAll("td")
                ).map(function (td) {

                    return td.innerText
                        .trim()
                        .replace(/\s+/g, " ");

                });

                csvData.push(columns);

            });

            const csv = csvData.map(function (row) {

                return row.map(function (value) {

                    return '"' +
                        value.replace(/"/g, '""') +
                        '"';

                }).join(",");

            }).join("\r\n");

            const blob = new Blob(
                ["\uFEFF" + csv],
                {
                    type: "text/csv;charset=utf-8;"
                }
            );

            const url = URL.createObjectURL(blob);

            const link = document.createElement("a");

            link.href = url;
            link.download = "EduKernel_Attendance_Report.csv";

            document.body.appendChild(link);

            link.click();

            link.remove();

            URL.revokeObjectURL(url);

        });

    }


    // ======================================
    // STUDENT ATTENDANCE CHART
    // ======================================

    const chartCanvas = document.getElementById(
        "studentAttendanceChart"
    );

    const chartData = window.eduAttendanceData;

    if (
        chartCanvas &&
        window.Chart &&
        chartData &&
        chartData.labels.length > 0
    ) {

        new Chart(chartCanvas, {

            type: "line",

            data: {

                labels: chartData.labels,

                datasets: [

                    {

                        label: "Student Attendance",

                        data: chartData.values,

                        borderColor: "#3478e5",

                        backgroundColor: "rgba(52,120,229,0.12)",

                        fill: true,

                        tension: 0.35,

                        borderWidth: 3,

                        pointRadius: 4,

                        pointHoverRadius: 7,

                        pointBackgroundColor: "#3478e5"

                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {
                    intersect: false,
                    mode: "index"
                },

                plugins: {

                    legend: {
                        display: true,
                        position: "top"
                    },

                    tooltip: {

                        callbacks: {

                            label: function (context) {

                                return "Attendance: " +
                                    context.parsed.y + "%";

                            }

                        }

                    }

                },

                scales: {

                    y: {

                        beginAtZero: true,

                        max: 100,

                        ticks: {

                            callback: function (value) {
                                return value + "%";
                            }

                        },

                        grid: {
                            color: "#edf1f6"
                        }

                    },

                    x: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        });

    }

});

/* =========================================
   EDUKERNEL SETTINGS PAGE
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    /* SETTINGS TABS */
    const settingsTabs = document.querySelectorAll('.settings-tab');
    const settingsSections = document.querySelectorAll('.settings-section');

    settingsTabs.forEach(function (tab) {

        tab.addEventListener('click', function () {

            const target = this.dataset.settingsTab;

            settingsTabs.forEach(function (item) {
                item.classList.remove('active');
            });

            settingsSections.forEach(function (section) {
                section.classList.remove('active');
            });

            this.classList.add('active');

            const targetSection = document.getElementById('settings-' + target);

            if (targetSection) {
                targetSection.classList.add('active');
            }

        });

    });


    /* SHOW / HIDE PASSWORD */
    document.querySelectorAll('.settings-password-toggle').forEach(function (button) {

        button.addEventListener('click', function () {

            const wrapper = this.closest('.settings-password-wrap');
            const input = wrapper ? wrapper.querySelector('input') : null;
            const icon = this.querySelector('i');

            if (!input || !icon) return;

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }

        });

    });


    /* CONFIRM PASSWORD MATCH */
    const passwordForm = document.getElementById('settingsPasswordForm');

    if (passwordForm) {

        passwordForm.addEventListener('submit', function (event) {

            const newPassword = this.querySelector('[name="new_password"]');
            const confirmPassword = this.querySelector('[name="confirm_password"]');

            if (
                newPassword &&
                confirmPassword &&
                newPassword.value !== confirmPassword.value
            ) {
                event.preventDefault();
                alert('New password and confirmation do not match.');
                confirmPassword.focus();
            }

        });

    }


    /* IMAGE FILE PREVIEW */
    document.querySelectorAll('.settings-upload-btn input[type="file"]').forEach(function (input) {

        input.addEventListener('change', function () {

            const file = this.files && this.files[0];

            if (!file) return;

            if (!file.type.startsWith('image/')) {
                alert('Please select a valid image.');
                this.value = '';
                return;
            }

            if (file.size > 3 * 1024 * 1024) {
                alert('Image must be smaller than 3 MB.');
                this.value = '';
                return;
            }

            const preview = this.closest('.settings-branding-item')
                ?.querySelector('.settings-image-preview');

            if (!preview) return;

            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = 'Selected image preview';

            preview.innerHTML = '';
            preview.appendChild(image);

        });

    });

});
/* ==========================================
   ADMIN LOGIN PASSWORD SHOW / HIDE
========================================== */

document.addEventListener("click", function (event) {

    const toggleButton = event.target.closest("[data-password-toggle]");

    if (!toggleButton) return;

    const inputId = toggleButton.getAttribute("data-password-toggle");
    const passwordInput = document.getElementById(inputId);

    if (!passwordInput) return;

    const eyeIcon = toggleButton.querySelector("i");

    if (passwordInput.type === "password") {

        passwordInput.type = "text";

        eyeIcon.classList.remove("fa-eye");
        eyeIcon.classList.add("fa-eye-slash");

        toggleButton.setAttribute("aria-label", "Hide password");
        toggleButton.setAttribute("aria-pressed", "true");

    } else {

        passwordInput.type = "password";

        eyeIcon.classList.remove("fa-eye-slash");
        eyeIcon.classList.add("fa-eye");

        toggleButton.setAttribute("aria-label", "Show password");
        toggleButton.setAttribute("aria-pressed", "false");

    }

});
/* ================= STREAM + SEMESTER BASED SUBJECT FILTER ================= */
document.addEventListener("DOMContentLoaded", function () {
    function normalizeSubjectFilter(value) {
        return String(value || "").toLowerCase().replace(/\s+/g, " ").trim();
    }
    document.querySelectorAll(".an-stream-select").forEach(function (streamSelect) {
        const form = streamSelect.closest("form");
        if (!form) return;
        const semesterSelect = form.querySelector(".an-semester-select");
        const subjectSelect = form.querySelector(".an-subject-select");
        if (!semesterSelect || !subjectSelect) return;
        const subjectOptions = Array.from(subjectSelect.options).slice(1).map(function (option) {
            return { value: option.value, text: option.textContent, stream: option.dataset.stream, semester: option.dataset.semester };
        });
        function refreshSubjectOptions() {
            const selectedStream = normalizeSubjectFilter(streamSelect.value);
            const selectedSemester = normalizeSubjectFilter(semesterSelect.value);
            const previous = subjectSelect.value;
            subjectSelect.innerHTML = '<option value="">Select Subject</option>';
            let matches = 0;
            subjectOptions.forEach(function (item) {
                const streamMatches = normalizeSubjectFilter(item.stream) === selectedStream;
                const semValue = normalizeSubjectFilter(item.semester);
                const semNum = selectedSemester.replace(/\D/g, "");
                const optionNum = semValue.replace(/\D/g, "");
                const semesterMatches = semValue === selectedSemester || (semNum !== "" && optionNum === semNum);
                if (selectedStream && selectedSemester && streamMatches && semesterMatches) {
                    const option = document.createElement("option");
                    option.value = item.value;
                    option.textContent = item.text;
                    subjectSelect.appendChild(option);
                    matches++;
                }
            });
            if (matches === 0) {
                const option = document.createElement("option");
                option.value = "";
                option.textContent = selectedStream && selectedSemester ? "No subjects available for this selection" : "Select Stream and Semester first";
                subjectSelect.appendChild(option);
            }
            if (Array.from(subjectSelect.options).some(option => option.value === previous)) subjectSelect.value = previous;
        }
        streamSelect.addEventListener("change", refreshSubjectOptions);
        semesterSelect.addEventListener("change", refreshSubjectOptions);
        refreshSubjectOptions();
    });
});
