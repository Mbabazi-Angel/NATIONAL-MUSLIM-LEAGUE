<?php
// Start session at the very top
session_start();

// Initialize CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Store errors for display
$errors = isset($_SESSION['errors']) ? $_SESSION['errors'] : [];
unset($_SESSION['errors']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>National Muslim League - Register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/index.css">

    <style>
        #form-message {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
            font-size: 14px;
            text-align: center;
        }
        .form-step {
            margin-bottom: 20px;
        }
        .error-message {
            color: red;
            font-size: 12px;
        }
    </style>
    <script>
        // Debug: Confirm jQuery is loaded
        if (typeof jQuery === 'undefined') {
            console.error("jQuery is not loaded. Check the path to js/jquery.min.js.");
        }

        // Function to display messages
        function showMessage(message) {
            let messageDiv = $("#form-message");
            messageDiv.text(message).show();
            setTimeout(function() {
                messageDiv.fadeOut("slow");
            }, 3000); // Message disappears after 3 seconds
        }

        function sectionSelector(btn_id_got) {
            console.log("sectionSelector called with ID: " + btn_id_got); // Debug log
            let direction = btn_id_got.substring(0, 4);
            let lastDigit = btn_id_got.substring(btn_id_got.length - 1);
            let next_section_num = direction === "next" ? parseInt(lastDigit) + 1 : parseInt(lastDigit) - 1;
            let current_section = "section_" + lastDigit;
            let next_section_div = "section_" + next_section_num;

            // Verify section IDs exist
            let currentSectionElement = document.getElementById(current_section);
            let nextSectionElement = document.getElementById(next_section_div);
            if (!currentSectionElement || !nextSectionElement) {
                console.error("Section not found: current=" + current_section + ", next=" + next_section_div);
                return;
            }

            currentSectionElement.style.display = "none";
            nextSectionElement.style.display = "block";

            // Update progress bar
            let progress = (next_section_num / 5) * 100;
            let progressBar = document.getElementById("progress-bar");
            if (progressBar) {
                progressBar.style.width = progress + "%";
                progressBar.setAttribute("aria-valuenow", progress);
            } else {
                console.error("Progress bar not found.");
            }
        }

        $(document).ready(function() {
            console.log("Document ready. jQuery is loaded."); // Debug log

            // Dynamic Academic Records
            let academicCount = 0;
            $("#myAdd").click(function() {
                academicCount++;
                let row = `
                    <tr>
                        <td><select name="academic[${academicCount}][level]" class="form-control" required>
                            <option value="" disabled selected>Academic Level</option>
                            <option value="Primary">Primary</option>
                            <option value="O-Level">O-Level</option>
                            <option value="A-Level">A-Level</option>
                            <option value="Tertiary">Tertiary</option>
                            <option value="University">University</option>
                        </select></td>
                        <td><input type="text" name="academic[${academicCount}][school]" class="form-control" required></td>
                        <td><input type="number" name="academic[${academicCount}][start_year]" class="form-control" required></td>
                        <td><input type="number" name="academic[${academicCount}][end_year]" class="form-control"></td>
                        <td><input type="text" name="academic[${academicCount}][award]" class="form-control"></td>
                        <td><input type="text" name="academic[${academicCount}][awarding_body]" class="form-control"></td>
                        <td><input type="file" name="academic[${academicCount}][award_file]" class="form-control" accept=".pdf,.png,.jpg,.jpeg"></td>
                    </tr>`;
                $("#table_value").append(row);
                showMessage("Academic level added.");
            });

            // Dynamic Previous Employment Records
            let employmentCount = 0;
            $("#addPreviousEmployment").click(function() {
                employmentCount++;
                let row = `
                    <tr>
                        <td><input type="text" name="previous_employment[${employmentCount}][employer_name]" class="form-control"></td>
                        <td><select name="previous_employment[${employmentCount}][employment_type]" class="form-control">
                            <option value="" disabled selected>Type</option>
                            <option value="Contract">Contract</option>
                            <option value="Part-Time">Part-Time</option>
                            <option value="Government">Government</option>
                            <option value="Private">Private</option>
                            <option value="Self-Employment">Self-Employment</option>
                        </select></td>
                        <td><input type="text" name="previous_employment[${employmentCount}][job_name]" class="form-control"></td>
                        <td><input type="number" name="previous_employment[${employmentCount}][start_year]" class="form-control year-input"></td>
                        <td><input type="number" name="previous_employment[${employmentCount}][end_year]" class="form-control year-input"></td>
                        <td><button type="button" class="btn btn-danger btn-sm remove-employment">Remove</button></td>
                    </tr>`;
                $("#previous_employment_table").append(row);
                showMessage("Previous employment added.");
            });

            // Remove Previous Employment Row
            $(document).on("click", ".remove-employment", function() {
                $(this).closest("tr").remove();
                showMessage("Previous employment removed.");
            });

            // Toggle Current Employment Fields
            $("#na_current_employment").change(function() {
                if ($(this).is(":checked")) {
                    $("#current_employment_fields").find("input, select").prop("disabled", true).removeAttr("required");
                    $("#current_employment_fields").find(".error-message").hide();
                } else {
                    $("#current_employment_fields").find("input, select").prop("disabled", false);
                    $("#current_employment_fields").find("select").attr("required", true);
                }
            });

            // Year Validation for Previous Employment
            $(document).on("change", ".year-input", function() {
                let $row = $(this).closest("tr");
                let startYear = $row.find("input[name$='[start_year]']").val();
                let endYear = $row.find("input[name$='[end_year]']").val();
                let currentYear = new Date().getFullYear();
                let $errorMessage = $row.find(".error-message");

                if (startYear && endYear && parseInt(endYear) < parseInt(startYear)) {
                    $row.find("input[name$='[end_year]']").addClass("error");
                    if (!$errorMessage.length) {
                        $row.find("input[name$='[end_year]']").after('<span class="error-message">End year cannot be earlier than start year.</span>');
                    }
                    $row.find(".error-message").show();
                } else if (startYear && parseInt(startYear) > currentYear) {
                    $row.find("input[name$='[start_year]']").addClass("error");
                    if (!$errorMessage.length) {
                        $row.find("input[name$='[start_year]']").after('<span class="error-message">Start year cannot be in the future.</span>');
                    }
                    $row.find(".error-message").show();
                } else {
                    $row.find("input").removeClass("error");
                    $row.find(".error-message").remove();
                }
            });

            // Form Submission Validation
            $("form").on("submit", function(e) {
                let isValid = true;
                $("#current_employment_fields").find("select[required]").each(function() {
                    if (!$(this).val() && !$("#na_current_employment").is(":checked")) {
                        $(this).addClass("error");
                        if (!$(this).next(".error-message").length) {
                            $(this).after('<span class="error-message">This field is required.</span>');
                        }
                        $(this).next(".error-message").show();
                        isValid = false;
                    } else {
                        $(this).removeClass("error");
                        $(this).next(".error-message").remove();
                    }
                });
                if (!isValid) {
                    e.preventDefault();
                    showMessage("Please fix the errors in the form.");
                }
            });
        });
    </script>
</head>
<body>
    <div class="container">
        <?php
        // Display errors stored from session
        foreach ($errors as $error) {
            echo '<div class="form-message error-message show">' . htmlspecialchars($error) . '</div>';
        }
        ?>
        <div class="progress">
            <div id="progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 20%;" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div id="form-message" class="alert alert-success" style="display: none; padding: 10px; margin-bottom: 20px;"></div>
        <form action="process.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <!-- Section 1: Member -->
            <div id="section_1" class="form-step">
                <h1>Member</h1>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="member_name">Member Name:</label>
                        <input type="text" name="member_name" id="member_name" class="form-control" required>
                    </div>
                    <div class="col-sm-4">
                        <label for="maiden_name">Maiden Name:</label>
                        <input type="text" name="maiden_name" class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <label for="gender">Gender:</label>
                        <select name="gender" class="form-control" required>
                            <option value="" disabled selected>Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="marital_status">Marital Status:</label>
                        <select name="marital_status" class="form-control" required>
                            <option value="" disabled selected>Marital Status</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Widow">Widow</option>
                            <option value="Divorced">Divorced</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label for="nationality">Nationality:</label>
                        <input type="text" name="nationality" class="form-control" required>
                    </div>
                    <div class="col-sm-4">
                        <label for="tribe">Tribe:</label>
                        <input type="text" name="tribe" class="form-control">
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="email">Email:</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                    <div class="col-sm-4">
                        <label for="phone1">Phone Contact 1:</label>
                        <input type="text" name="phone1" class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <label for="phone2">Phone Contact 2:</label>
                        <input type="text" name="phone2" class="form-control">
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="current_photo">Current Photo:</label>
                        <input type="file" name="current_photo" class="form-control" accept=".png,.jpg,.jpeg">
                    </div>
                    <div class="col-sm-4">
                        <label for="current_district">Current District:</label>
                        <input type="text" name="current_district" class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <label for="current_parish">Current Parish:</label>
                        <input type="text" name="current_parish" class="form-control">
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="current_town">Current Town:</label>
                        <input type="text" name="current_town" class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <label for="district_of_origin">District of Origin:</label>
                        <input type="text" name="district_of_origin" class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <label for="town_of_origin">Town of Origin:</label>
                        <input type="text" name="town_of_origin" class="form-control">
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-2">
                        <button type="button" id="next_btn_1" class="btn btn-success" onclick="sectionSelector(this.id)">Next</button>
                    </div>
                </div>
            </div>
            <!-- Section 2: Guardianship -->
            <div id="section_2" class="form-step" style="display: none;">
                <h1>Guardianship</h1>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="father_name">Father's Name:</label>
                        <input type="text" name="father_name" class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <label for="father_address">Father's Address:</label>
                        <input type="text" name="father_address" class="form-control">
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="mother_name">Mother's Name:</label>
                        <input type="text" name="mother_name" class="form-control">
                    </div>
                    <div class="col-sm-4">
                        <label for="mother_address">Mother's Address:</label>
                        <input type="text" name="mother_address" class="form-control">
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-2">
                        <button type="button" id="back_btn_2" class="btn btn-danger" onclick="sectionSelector(this.id)">Back</button>
                    </div>
                    <div class="col-sm-8"></div>
                    <div class="col-sm-2">
                        <button type="button" id="next_btn_2" class="btn btn-success" onclick="sectionSelector(this.id)">Next</button>
                    </div>
                </div>
            </div>
            <!-- Section 3: Academic Background -->
            <div id="section_3" class="form-step" style="display: none;">
                <h1>Academic Background</h1>
                <div class="row">
                    <div class="col-sm-12">
                        <table class="table table-bordered" id="table_value">
                            <tr>
                                <th>Academic Level</th>
                                <th>School</th>
                                <th>Start Year</th>
                                <th>End Year</th>
                                <th>Award</th>
                                <th>Awarding Body</th>
                                <th>File</th>
                            </tr>
                        </table>
                        <button type="button" class="btn btn-primary" id="myAdd">Add Academic Level</button>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-2">
                        <button type="button" id="back_btn_3" class="btn btn-danger" onclick="sectionSelector(this.id)">Back</button>
                    </div>
                    <div class="col-sm-8"></div>
                    <div class="col-sm-2">
                        <button type="button" id="next_btn_3" class="btn btn-success" onclick="sectionSelector(this.id)">Next</button>
                    </div>
                </div>
            </div>
            <!-- Section 4: Employment -->
            <div id="section_4" class="form-step" style="display: none;">
                <h1>Employment</h1>
                <!-- Previous Employment Subsection -->
                <div class="employment-section">
                    <h3>Previous Employment</h3>
                    <div class="row">
                        <div class="col-sm-12">
                            <table class="table table-bordered" id="previous_employment_table">
                                <tr>
                                    <th>Employer's Name</th>
                                    <th>Employment Type</th>
                                    <th>Job Name</th>
                                    <th>Start Year</th>
                                    <th>End Year</th>
                                    <th>Action</th>
                                </tr>
                            </table>
                            <button type="button" class="btn btn-primary" id="addPreviousEmployment">Add Previous Employment</button>
                        </div>
                    </div>
                </div>
                <!-- Current Employment Subsection -->
                <div class="employment-section">
                    <h3>Current Employment</h3>
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="na-checkbox">
                                <input type="checkbox" id="na_current_employment" name="na_current_employment" value="1">
                                <label for="na_current_employment">N/A (Not Currently Employed)</label>
                            </div>
                        </div>
                    </div>
                    <div id="current_employment_fields">
                        <div class="row">
                            <div class="col-sm-4">
                                <label for="current_employer_name">Employer's Name:</label>
                                <input type="text" name="current_employer_name" class="form-control">
                            </div>
                            <div class="col-sm-4">
                                <label for="current_employment_type">Employment Type:</label>
                                <select name="current_employment_type" class="form-control" required>
                                    <option value="" disabled selected>Employment Type</option>
                                    <option value="Contract">Contract</option>
                                    <option value="Part-Time">Part-Time</option>
                                    <option value="Government">Government</option>
                                    <option value="Private">Private</option>
                                    <option value="Self-Employment">Self-Employment</option>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <label for="current_job_name">Job Name:</label>
                                <input type="text" name="current_job_name" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <label for="willing_to_employ">Willing to Employ Others:</label>
                                <select name="willing_to_employ" class="form-control">
                                    <option value="No" selected>No</option>
                                    <option value="Yes">Yes</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-2">
                        <button type="button" id="back_btn_4" class="btn btn-danger" onclick="sectionSelector(this.id)">Back</button>
                    </div>
                    <div class="col-sm-8"></div>
                    <div class="col-sm-2">
                        <button type="button" id="next_btn_4" class="btn btn-success" onclick="sectionSelector(this.id)">Next</button>
                    </div>
                </div>
            </div>
            <!-- Section 5: User -->
            <div id="section_5" class="form-step" style="display: none;">
                <h1>User</h1>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="username">Username:</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-sm-4">
                        <label for="user_email">Email:</label>
                        <input type="email" name="user_email" class="form-control" required>
                    </div>
                    <div class="col-sm-4">
                        <label for="contact">Contact:</label>
                        <input type="text" name="contact" class="form-control">
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-4">
                        <label for="password">Password:</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-2">
                        <button type="button" id="back_btn_5" class="btn btn-danger" onclick="sectionSelector(this.id)">Back</button>
                    </div>
                    <div class="col-sm-8"></div>
                    <div class="col-sm-2">
                        <button type="submit" class="btn btn-info">Submit</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</body>
</html>