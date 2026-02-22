<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/sections.php';

// Get settings for student ID generation
$settings = getSettings();
$collegeCode = $settings['college_code'];
$nextStudentNumber = $settings['next_student_number'];
$nextStudentId = $collegeCode . '-' . str_pad($nextStudentNumber, 5, '0', STR_PAD_LEFT);

// Get courses for dropdown
$courses = getAllCourses();

// Handle AJAX enrollment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'enroll_student') {
    header('Content-Type: application/json');
    
    try {
        $studentData = [
            'first_name' => $_POST['firstName'] ?? '',
            'middle_name' => $_POST['middleName'] ?? '',
            'last_name' => $_POST['lastName'] ?? '',
            'date_of_birth' => $_POST['dateOfBirth'] ?? '',
            'place_of_birth' => $_POST['placeOfBirth'] ?? '',
            'sex' => $_POST['sex'] ?? '',
            'civil_status' => $_POST['status'] ?? '',
            'nationality' => $_POST['nationality'] ?? '',
            'religion' => $_POST['religion'] ?? '',
            'address' => $_POST['address'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'email' => $_POST['email'] ?? '',
            'guardian_name' => $_POST['guardianName'] ?? '',
            'guardian_phone' => $_POST['guardianPhone'] ?? '',
            'guardian_relationship' => $_POST['guardianRelationship'] ?? '',
            'course' => $_POST['course'] ?? '',
            'year_level' => $_POST['year'] ?? '',
            'section' => $_POST['section'] ?? '',
            'enrollment_date' => $_POST['enrollmentDate'] ?? date('Y-m-d'),
            'status' => 'Enrolled'
        ];
        
        $newStudentId = addStudent($studentData);
        
        if ($newStudentId) {
            echo json_encode([
                'success' => true,
                'student' => [
                    'student_id' => $newStudentId,
                    'first_name' => $studentData['first_name'],
                    'last_name'  => $studentData['last_name'],
                ],
                'message' => 'Student enrolled successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Failed to enroll student. Please check that all required fields are filled correctly.'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Build section data with student counts for JavaScript
$sectionsGrouped = getSectionsGrouped();
$sectionDataForJs = [];
foreach ($sectionsGrouped as $courseName => $yearGroups) {
    $sectionDataForJs[$courseName] = [];
    foreach ($yearGroups as $yearLevel => $sectionNames) {
        $sectionDataForJs[$courseName][$yearLevel] = [];
        foreach ($sectionNames as $sec) {
            $count = getSectionStudentCount($sec);
            $sectionDataForJs[$courseName][$yearLevel][] = [
                'name'  => $sec,
                'count' => $count
            ];
        }
    }
}
?>
<script>
    const allSectionsData = <?php echo json_encode($sectionDataForJs); ?>;
</script>
<!-- Student Enrollment Form -->
<style>
    .input-error {
        border-color: #ef4444 !important;
        background-color: #fef2f2 !important;
    }
    
    .form-step {
        animation: fadeIn 0.3s ease-in;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/css/intlTelInput.css" />
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/intlTelInput.min.js"></script>
<style>
    .iti { width: 100%; }
    .iti__flag-container { z-index: 10; }
</style>

<div class="max-w-4xl mx-auto">
    <div class="card bg-white shadow-md mb-6">
        <div class="card-body">
            <h2 class="card-title text-2xl font-bold text-gray-800 mb-2">New Student Enrollment</h2>
            <p class="text-gray-600">Complete all sections to enroll a new student</p>
        </div>
    </div>

    <!-- Progress Indicator -->
    <div class="card bg-white shadow-md mb-6">
        <div class="card-body">
            <div class="flex justify-between items-center">
                <div class="flex flex-col items-center flex-1">
                    <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold step-1" id="step-1">1</div>
                    <p class="text-xs text-gray-600 mt-2">Personal</p>
                </div>
                <div class="flex-1 h-1 bg-gray-300 mx-2" id="progress-1"></div>
                <div class="flex flex-col items-center flex-1">
                    <div class="w-10 h-10 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-bold" id="step-2">2</div>
                    <p class="text-xs text-gray-600 mt-2">Contact</p>
                </div>
                <div class="flex-1 h-1 bg-gray-300 mx-2" id="progress-2"></div>
                <div class="flex flex-col items-center flex-1">
                    <div class="w-10 h-10 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-bold" id="step-3">3</div>
                    <p class="text-xs text-gray-600 mt-2">Guardian</p>
                </div>
                <div class="flex-1 h-1 bg-gray-300 mx-2" id="progress-3"></div>
                <div class="flex flex-col items-center flex-1">
                    <div class="w-10 h-10 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-bold" id="step-4">4</div>
                    <p class="text-xs text-gray-600 mt-2">Academic</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Enrollment Form -->
    <form id="enrollmentForm" class="space-y-6">
        <!-- Step 1: Personal Information -->
        <div class="form-step card bg-white shadow-md" data-step="1">
            <div class="card-body">
                <h3 class="card-title text-lg font-bold mb-6 text-gray-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Personal Information
                </h3>

                <!-- Generated Student ID -->
                <div class="alert alert-info mb-6">
                    <svg class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>
                        <h3 class="font-bold">Generated Student ID</h3>
                        <div class="text-2xl font-bold text-primary mt-2" id="studentIdDisplay"><?php echo htmlspecialchars($nextStudentId); ?></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <!-- First Name -->
                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-semibold">First Name</span>
                        </label>
                        <input type="text" name="firstName" placeholder="First name" class="input input-bordered" required />
                    </div>

                    <!-- Middle Name -->
                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-semibold">Middle Name</span>
                        </label>
                        <input type="text" name="middleName" placeholder="Middle name" class="input input-bordered" />
                    </div>

                    <!-- Last Name -->
                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-semibold">Last Name</span>
                        </label>
                        <input type="text" name="lastName" placeholder="Last name" class="input input-bordered" required />
                    </div>
                </div>

                <!-- Date of Birth -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-semibold">Date of Birth</span>
                        </label>
                        <input type="date" name="dateOfBirth" class="input input-bordered" required />
                    </div>
                </div>

                <!-- Place of Birth - Cascading Dropdowns -->
                <div class="mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Place of Birth</span>
                    </label>
                    <div class="form-control">
                        <input type="text" name="placeOfBirth" id="placeOfBirth" placeholder="Enter full place of birth (e.g., Brgy. San Jose, City of San Fernando, Pampanga)" class="input input-bordered" required />
                    </div>
                </div>

                <!-- Sex and Status -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-semibold">Sex</span>
                        </label>
                        <select name="sex" class="select select-bordered" required>
                            <option value="">Select sex</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-semibold">Civil Status</span>
                        </label>
                        <select name="status" class="select select-bordered" required>
                            <option value="">Select status</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Divorced">Divorced</option>
                            <option value="Widowed">Widowed</option>
                        </select>
                    </div>
                </div>

                <!-- Nationality and Religion -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-semibold">Nationality</span>
                        </label>
                        <input type="text" name="nationality" placeholder="e.g., Filipino" class="input input-bordered" required />
                    </div>

                    <div class="form-control">
                        <label class="label">
                            <span class="label-text font-semibold">Religion</span>
                        </label>
                        <select name="religion" id="religion" class="select select-bordered" required onchange="document.getElementById('religionOther').classList.toggle('hidden', this.value !== 'Other')">
                            <option value="">Select religion</option>
                            <optgroup label="Christianity">
                                <option value="Roman Catholic">Roman Catholic</option>
                                <option value="Iglesia ni Cristo">Iglesia ni Cristo</option>
                                <option value="Born Again Christian">Born Again Christian</option>
                                <option value="Evangelical">Evangelical</option>
                                <option value="Baptist">Baptist</option>
                                <option value="Seventh-day Adventist">Seventh-day Adventist</option>
                                <option value="Pentecostal">Pentecostal</option>
                                <option value="Methodist">Methodist</option>
                                <option value="Philippine Independent Church (Aglipayan)">Philippine Independent Church (Aglipayan)</option>
                                <option value="United Church of Christ in the Philippines">United Church of Christ in the Philippines (UCCP)</option>
                                <option value="Christian and Missionary Alliance">Christian and Missionary Alliance (CAMACOP)</option>
                                <option value="El Shaddai">El Shaddai</option>
                                <option value="Members Church of God International">Members Church of God International (Ang Dating Daan)</option>
                                <option value="Kingdom of Jesus Christ">Kingdom of Jesus Christ</option>
                                <option value="Church of Jesus Christ of Latter-day Saints">Church of Jesus Christ of Latter-day Saints (Mormon)</option>
                                <option value="Jehovah's Witnesses">Jehovah's Witnesses</option>
                            </optgroup>
                            <optgroup label="Other Religions">
                                <option value="Islam">Islam</option>
                                <option value="Buddhism">Buddhism</option>
                                <option value="Hinduism">Hinduism</option>
                                <option value="No Religion / Nondenominational">No Religion / Nondenominational</option>
                                <option value="Other">Other (please specify)</option>
                            </optgroup>
                        </select>
                        <input type="text" name="religionOther" id="religionOther" class="input input-bordered mt-2 hidden" placeholder="Please specify your religion" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 2: Contact Information -->
        <div class="form-step hidden card bg-white shadow-md" data-step="2">
            <div class="card-body">
                <h3 class="card-title text-lg font-bold mb-6 text-gray-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                    Contact Information
                </h3>

                <!-- Complete Address - Single Textbox -->
                <div class="mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Complete Address</span>
                    </label>
                    <div class="form-control mb-2">
                        <input type="text" name="address" id="completeAddress" placeholder="Enter complete address" class="input input-bordered input-sm flex-1" required />
                    </div>
                    <div class="form-control mb-2">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <!-- Region -->
                            <div class="form-control">
                                <label class="label">
                                    <span class="label-text text-sm">Region</span>
                                </label>
                                <select name="addrRegion" id="addrRegion" class="select select-bordered select-sm" required onchange="loadAddrProvinces()">
                                    <option value="">Select Region</option>
                                </select>
                            </div>
                            <!-- Province -->
                            <div class="form-control">
                                <label class="label">
                                    <span class="label-text text-sm">Province</span>
                                </label>
                                <select name="addrProvince" id="addrProvince" class="select select-bordered select-sm" required onchange="loadAddrCities()" disabled>
                                    <option value="">Select Province</option>
                                </select>
                            </div>
                            <!-- City/Municipality -->
                            <div class="form-control">
                                <label class="label">
                                    <span class="label-text text-sm">City/Municipality</span>
                                </label>
                                <select name="addrCity" id="addrCity" class="select select-bordered select-sm" required onchange="loadAddrBarangays()" disabled>
                                    <option value="">Select City/Municipality</option>
                                </select>
                            </div>
                            <!-- Barangay -->
                            <div class="form-control">
                                <label class="label">
                                    <span class="label-text text-sm">Barangay</span>
                                </label>
                                <select name="addrBarangay" id="addrBarangay" class="select select-bordered select-sm" required onchange="updateAddress()" disabled>
                                    <option value="">Select Barangay</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Number -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Contact Number</span>
                    </label>
                    <input type="tel" id="studentPhoneInput" class="input input-bordered w-full" placeholder="9175551234" required />
                    <input type="hidden" name="phone" id="studentPhoneHidden" />
                    <label class="label" id="studentPhoneError" style="display:none">
                        <span class="label-text-alt text-red-500">Please enter a valid phone number.</span>
                    </label>
                </div>

                <!-- Email Address -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Email Address</span>
                    </label>
                    <input type="email" name="email" placeholder="student@email.com" class="input input-bordered" required />
                </div>
            </div>
        </div>

        <!-- Step 3: Guardian Information -->
        <div class="form-step hidden card bg-white shadow-md" data-step="3">
            <div class="card-body">
                <h3 class="card-title text-lg font-bold mb-6 text-gray-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 8.646 4 4 0 010-8.646M12 20H7m5 0h5m0 0a8.001 8.001 0 01-8-8v-6m8 8v6m0 0h3m-3 0h-3"></path>
                    </svg>
                    Guardian Information
                </h3>
                <!-- Guardian Full Name -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Guardian Full Name</span>
                    </label>
                    <input type="text" name="guardianName" placeholder="Full name" class="input input-bordered" required />
                </div>
                <!-- Guardian Contact Number -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Guardian Contact Number</span>
                    </label>
                    <input type="tel" id="guardianPhoneInput" class="input input-bordered w-full" placeholder="9175551234" required />
                    <input type="hidden" name="guardianPhone" id="guardianPhoneHidden" />
                    <label class="label" id="guardianPhoneError" style="display:none">
                        <span class="label-text-alt text-red-500">Please enter a valid phone number.</span>
                    </label>
                </div>
                <!-- Guardian Address -->
                <div class="mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Guardian Complete Address</span>
                    </label>
                    <div class="form-control mb-2 flex flex-row gap-2 items-center">
                        <input type="text" name="guardianAddress" id="guardianAddress" placeholder="Auto-filled from dropdowns below" class="input input-bordered input-sm flex-1" readonly />
                        <button type="button" class="btn btn-sm btn-outline whitespace-nowrap" onclick="copyStudentAddressToGuardian()">Same as Student</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <!-- Guardian Region -->
                        <div class="form-control">
                            <label class="label"><span class="label-text text-sm">Region</span></label>
                            <select name="guardRegion" id="guardRegion" class="select select-bordered select-sm" onchange="loadGuardProvinces()">
                                <option value="">Select Region</option>
                            </select>
                        </div>
                        <!-- Guardian Province -->
                        <div class="form-control">
                            <label class="label"><span class="label-text text-sm">Province</span></label>
                            <select name="guardProvince" id="guardProvince" class="select select-bordered select-sm" onchange="loadGuardCities()" disabled>
                                <option value="">Select Province</option>
                            </select>
                        </div>
                        <!-- Guardian City -->
                        <div class="form-control">
                            <label class="label"><span class="label-text text-sm">City/Municipality</span></label>
                            <select name="guardCity" id="guardCity" class="select select-bordered select-sm" onchange="loadGuardBarangays()" disabled>
                                <option value="">Select City/Municipality</option>
                            </select>
                        </div>
                        <!-- Guardian Barangay -->
                        <div class="form-control">
                            <label class="label"><span class="label-text text-sm">Barangay</span></label>
                            <select name="guardBarangay" id="guardBarangay" class="select select-bordered select-sm" onchange="updateGuardianAddress()" disabled>
                                <option value="">Select Barangay</option>
                            </select>
                        </div>
                    </div>
                </div>
                <!-- Guardian Religion -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Guardian Religion</span>
                    </label>
                    <select name="guardianReligion" id="guardianReligion" class="select select-bordered" required onchange="document.getElementById('guardianReligionOther').classList.toggle('hidden', this.value !== 'Other')">
                        <option value="">Select religion</option>
                        <optgroup label="Christianity">
                            <option value="Roman Catholic">Roman Catholic</option>
                            <option value="Iglesia ni Cristo">Iglesia ni Cristo</option>
                            <option value="Born Again Christian">Born Again Christian</option>
                            <option value="Evangelical">Evangelical</option>
                            <option value="Baptist">Baptist</option>
                            <option value="Seventh-day Adventist">Seventh-day Adventist</option>
                            <option value="Pentecostal">Pentecostal</option>
                            <option value="Methodist">Methodist</option>
                            <option value="Philippine Independent Church (Aglipayan)">Philippine Independent Church (Aglipayan)</option>
                            <option value="United Church of Christ in the Philippines">United Church of Christ in the Philippines (UCCP)</option>
                            <option value="Christian and Missionary Alliance">Christian and Missionary Alliance (CAMACOP)</option>
                            <option value="El Shaddai">El Shaddai</option>
                            <option value="Members Church of God International">Members Church of God International (Ang Dating Daan)</option>
                            <option value="Kingdom of Jesus Christ">Kingdom of Jesus Christ</option>
                            <option value="Church of Jesus Christ of Latter-day Saints">Church of Jesus Christ of Latter-day Saints (Mormon)</option>
                            <option value="Jehovah's Witnesses">Jehovah's Witnesses</option>
                        </optgroup>
                        <optgroup label="Other Religions">
                            <option value="Islam">Islam</option>
                            <option value="Buddhism">Buddhism</option>
                            <option value="Hinduism">Hinduism</option>
                            <option value="No Religion / Nondenominational">No Religion / Nondenominational</option>
                            <option value="Other">Other (please specify)</option>
                        </optgroup>
                    </select>
                    <input type="text" name="guardianReligionOther" id="guardianReligionOther" class="input input-bordered mt-2 hidden" placeholder="Please specify religion" />
                </div>
                <!-- Relationship -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Relationship</span>
                    </label>
                    <select name="guardianRelationship" id="guardianRelationship" class="select select-bordered" required>
                        <option value="">Select relationship</option>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Guardian">Guardian</option>
                        <option value="Sibling">Sibling</option>
                        <option value="Other">Other</option>
                    </select>
                    <input type="text" name="guardianRelationshipOther" id="guardianRelationshipOther" class="input input-bordered mt-2 hidden" placeholder="If Other, please specify" />
                </div>
            </div>
        </div>

        <!-- Step 4: Academic Information -->
        <div class="form-step hidden card bg-white shadow-md" data-step="4">
            <div class="card-body">
                <h3 class="card-title text-lg font-bold mb-6 text-gray-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C6.5 6.253 3 9.756 3 14s3.5 7.747 9 7.747m0-13c5.5 0 9 3.503 9 7.747"></path>
                    </svg>
                    Academic Information
                </h3>

                <!-- Course/Program Selection -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Course/Program</span>
                    </label>
                    <select name="course" id="programSelect" class="select select-bordered" required onchange="loadSubjects(); filterSections();">
                        <option value="">Select course/program</option>
                        <option value="Bachelor of Science in Computer Science">Bachelor of Science in Computer Science (BSCS)</option>
                        <option value="Bachelor of Science in Information Technology">Bachelor of Science in Information Technology (BSIT)</option>
                        <option value="Bachelor of Science in Computer Engineering">Bachelor of Science in Computer Engineering (BSCpE)</option>
                    </select>
                </div>

                <!-- Year Level -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Year Level</span>
                    </label>
                    <select name="year" id="yearSelect" class="select select-bordered" required onchange="loadSubjects(); filterSections();">
                        <option value="">Select year</option>
                        <option value="First Year">First Year</option>
                        <option value="Second Year">Second Year</option>
                        <option value="Third Year">Third Year</option>
                        <option value="Fourth Year">Fourth Year</option>
                    </select>
                </div>

                <!-- Section Selection -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Section</span>
                    </label>
                    <select name="section" id="sectionSelect" class="select select-bordered" required>
                        <option value="">Select course and year level first</option>
                    </select>
                    <label class="label">
                        <span class="label-text-alt text-gray-500">Only sections with less than 30 students are shown</span>
                    </label>
                </div>

                <!-- Subjects Selection -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Subjects to Enroll</span>
                    </label>
                    <div id="subjectsContainer" class="border rounded-lg p-4 bg-gray-50 min-h-[100px]">
                        <p class="text-gray-500 text-sm text-center py-4">Please select a course/program and year level first</p>
                    </div>
                    <label class="label">
                        <span class="label-text-alt text-gray-500">Select all subjects the student will enroll in</span>
                    </label>
                    <!-- Hidden field to store selected subjects -->
                    <input type="hidden" name="subjects" id="selectedSubjects" />
                </div>

                <!-- Enrollment Date -->
                <div class="form-control mb-6">
                    <label class="label">
                        <span class="label-text font-semibold">Enrollment Date</span>
                    </label>
                    <input type="date" name="enrollmentDate" id="enrollmentDate" class="input input-bordered" required />
                    <label class="label">
                        <span class="label-text-alt text-gray-500">Auto-filled with today's date</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="card bg-white shadow-md">
            <div class="card-body">
                <div class="flex justify-between items-center">
                    <button type="button" id="prevBtn" class="btn btn-outline" style="display: none;">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                        Previous
                    </button>

                    <div class="text-sm text-gray-600" id="stepIndicator">Step 1 of 4</div>

                    <div class="space-x-3">
                        <button type="button" class="btn btn-outline" id="draftBtn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h6a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V5z"></path>
                            </svg>
                            Save Draft
                        </button>
                        <button type="button" id="nextBtn" class="btn btn-primary">
                            Next
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Success Modal -->
<dialog id="successModal" class="modal">
    <div class="modal-box">
        <button type="button" class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2" onclick="document.getElementById('successModal').close()">✕</button>
        <h3 class="font-bold text-lg text-green-600 mb-4">
            <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            Enrollment Successful!
        </h3>
        <p class="text-gray-700 mb-4">Student has been successfully enrolled in the system.</p>
        <div class="alert alert-info mb-6">
            <div>
                <p class="text-sm">Student ID: <strong id="confirmStudentId"></strong></p>
                <p class="text-sm">Name: <strong id="confirmStudentName"></strong></p>
            </div>
        </div>
        <div class="modal-action">
            <button type="button" class="btn btn-primary" onclick="redirectToDashboard()">
                Back to Dashboard
            </button>
            <button type="button" class="btn btn-outline" onclick="resetAndNewEnrollment()">
                Enroll Another Student
            </button>
        </div>
    </div>
</dialog>

<!-- Summary Confirmation Modal -->
<dialog id="summaryModal" class="modal">
    <div class="modal-box max-w-3xl">
        <button type="button" class="btn btn-sm btn-circle btn-ghost absolute right-2 top-2" onclick="document.getElementById('summaryModal').close()">✕</button>
        <h3 class="font-bold text-xl text-primary mb-4">
            <svg class="w-6 h-6 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            Student Information Summary
        </h3>
        <p class="text-gray-600 mb-4">Please review the information below before confirming enrollment.</p>
        
        <div class="space-y-4">
            <!-- Student ID -->
            <div class="alert alert-info">
                <svg class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <p class="text-sm font-semibold">Student ID</p>
                    <p class="text-lg font-bold" id="summaryStudentId"></p>
                </div>
            </div>

            <!-- Personal Information -->
            <div class="collapse collapse-open bg-base-200 rounded-lg">
                <div class="collapse-title font-semibold bg-gray-100">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Personal Information
                </div>
                <div class="collapse-content bg-white">
                    <div class="grid grid-cols-2 gap-2 text-sm pt-2">
                        <div><span class="text-gray-500">Full Name:</span></div>
                        <div class="font-medium" id="summaryFullName"></div>
                        <div><span class="text-gray-500">Date of Birth:</span></div>
                        <div class="font-medium" id="summaryDOB"></div>
                        <div><span class="text-gray-500">Place of Birth:</span></div>
                        <div class="font-medium" id="summaryPOB"></div>
                        <div><span class="text-gray-500">Sex:</span></div>
                        <div class="font-medium" id="summarySex"></div>
                        <div><span class="text-gray-500">Civil Status:</span></div>
                        <div class="font-medium" id="summaryCivilStatus"></div>
                        <div><span class="text-gray-500">Nationality:</span></div>
                        <div class="font-medium" id="summaryNationality"></div>
                        <div><span class="text-gray-500">Religion:</span></div>
                        <div class="font-medium" id="summaryReligion"></div>
                    </div>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="collapse collapse-open bg-base-200 rounded-lg">
                <div class="collapse-title font-semibold bg-gray-100">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                    Contact Information
                </div>
                <div class="collapse-content bg-white">
                    <div class="grid grid-cols-2 gap-2 text-sm pt-2">
                        <div><span class="text-gray-500">Address:</span></div>
                        <div class="font-medium" id="summaryAddress"></div>
                        <div><span class="text-gray-500">Phone:</span></div>
                        <div class="font-medium" id="summaryPhone"></div>
                        <div><span class="text-gray-500">Email:</span></div>
                        <div class="font-medium" id="summaryEmail"></div>
                    </div>
                </div>
            </div>

            <!-- Guardian Information -->
            <div class="collapse collapse-open bg-base-200 rounded-lg">
                <div class="collapse-title font-semibold bg-gray-100">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Guardian Information
                </div>
                <div class="collapse-content bg-white">
                    <div class="grid grid-cols-2 gap-2 text-sm pt-2">
                        <div><span class="text-gray-500">Guardian Name:</span></div>
                        <div class="font-medium" id="summaryGuardianName"></div>
                        <div><span class="text-gray-500">Guardian Phone:</span></div>
                        <div class="font-medium" id="summaryGuardianPhone"></div>
                        <div><span class="text-gray-500">Relationship:</span></div>
                        <div class="font-medium" id="summaryGuardianRelationship"></div>
                    </div>
                </div>
            </div>

            <!-- Academic Information -->
            <div class="collapse collapse-open bg-base-200 rounded-lg">
                <div class="collapse-title font-semibold bg-gray-100">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path>
                    </svg>
                    Academic Information
                </div>
                <div class="collapse-content bg-white">
                    <div class="grid grid-cols-2 gap-2 text-sm pt-2">
                        <div><span class="text-gray-500">Course/Program:</span></div>
                        <div class="font-medium" id="summaryCourse"></div>
                        <div><span class="text-gray-500">Year Level:</span></div>
                        <div class="font-medium" id="summaryYear"></div>
                        <div><span class="text-gray-500">Enrollment Date:</span></div>
                        <div class="font-medium" id="summaryEnrollmentDate"></div>
                    </div>
                    <div class="mt-3 pt-3 border-t">
                        <p class="text-gray-500 text-sm mb-2">Enrolled Subjects:</p>
                        <div id="summarySubjects" class="text-sm"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="divider"></div>

        <div class="modal-action">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('summaryModal').close()">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
                </svg>
                Go Back & Edit
            </button>
            <button type="button" class="btn btn-primary" id="confirmEnrollBtn" onclick="confirmEnrollment()">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Confirm & Enroll Student
            </button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button>close</button>
    </form>
</dialog>

<script>
    // --- Student City/Municipality Dropdown (Step 2) ---
    document.addEventListener('DOMContentLoaded', function() {
        const studentCitySelect = document.getElementById('studentCity');
        if (studentCitySelect) {
            let allCities = [];
            Object.values(philippineData.cities).forEach(arr => allCities = allCities.concat(arr));
            allCities = allCities.filter((v, i, a) => a.findIndex(t => t.name === v.name) === i); // unique by name
            allCities.sort((a, b) => a.name.localeCompare(b.name));
            allCities.forEach(city => {
                const option = document.createElement('option');
                option.value = city.name;
                option.textContent = city.name;
                studentCitySelect.appendChild(option);
            });
        }
    });
    // --- Guardian Section Logic ---
    document.addEventListener('DOMContentLoaded', function() {
        // Populate Guardian City/Municipality dropdown (alphabetical, all cities)
        const guardianCitySelect = document.getElementById('guardianCity');
        if (guardianCitySelect) {
            let allCities = [];
            Object.values(philippineData.cities).forEach(arr => allCities = allCities.concat(arr));
            allCities = allCities.filter((v, i, a) => a.findIndex(t => t.name === v.name) === i); // unique by name
            allCities.sort((a, b) => a.name.localeCompare(b.name));
            allCities.forEach(city => {
                const option = document.createElement('option');
                option.value = city.name;
                option.textContent = city.name;
                guardianCitySelect.appendChild(option);
            });
        }

        // Guardian Religion: show textbox if 'Other' selected
        const guardianReligion = document.getElementById('guardianReligion');
        const guardianReligionOther = document.getElementById('guardianReligionOther');
        if (guardianReligion && guardianReligionOther) {
            guardianReligion.addEventListener('change', function() {
                guardianReligionOther.classList.toggle('hidden', this.value !== 'Other');
                if (this.value !== 'Other') guardianReligionOther.value = '';
            });
        }

        // Student Religion: show textbox if 'Other' selected
        const religion = document.getElementById('religion');
        const religionOther = document.getElementById('religionOther');
        if (religion && religionOther) {
            religion.addEventListener('change', function() {
                religionOther.classList.toggle('hidden', this.value !== 'Other');
                if (this.value !== 'Other') religionOther.value = '';
            });
        }

        // Guardian Relationship: show textbox if 'Other' selected
        const guardianRelationship = document.getElementById('guardianRelationship');
        const guardianRelationshipOther = document.getElementById('guardianRelationshipOther');
        if (guardianRelationship && guardianRelationshipOther) {
            guardianRelationship.addEventListener('change', function() {
                guardianRelationshipOther.classList.toggle('hidden', this.value !== 'Other');
                if (this.value !== 'Other') guardianRelationshipOther.value = '';
            });
        }

        // Same address as student logic
        const sameAsBtn = document.getElementById('sameAsStudentAddressBtn');
        const studentAddress = document.getElementById('completeAddress');
        const guardianAddress = document.getElementById('guardianAddress');
        const studentCity = document.getElementById('addrCity');
        const guardianCity = document.getElementById('guardianCity');
        let sameMode = false;
        if (sameAsBtn && studentAddress && guardianAddress && studentCity && guardianCity) {
            sameAsBtn.addEventListener('click', function() {
                sameMode = !sameMode;
                if (sameMode) {
                    guardianAddress.value = studentAddress.value;
                    guardianAddress.setAttribute('readonly', 'readonly');
                    guardianCity.value = studentCity.options[studentCity.selectedIndex]?.text || '';
                    guardianCity.setAttribute('disabled', 'disabled');
                    sameAsBtn.classList.add('btn-primary');
                    sameAsBtn.textContent = 'Unlink address';
                } else {
                    guardianAddress.removeAttribute('readonly');
                    guardianCity.removeAttribute('disabled');
                    sameAsBtn.classList.remove('btn-primary');
                    sameAsBtn.textContent = 'Same address as Student?';
                }
            });
        }
    });
    let currentStep = 1;
    const totalSteps = 4;
    let formData = {};
    
    // PHP data passed to JavaScript
    const collegeCode = '<?php echo $collegeCode; ?>';
    let nextStudentNumber = <?php echo $nextStudentNumber; ?>;

    document.addEventListener('DOMContentLoaded', function() {
        console.log('Enrollment form initializing...');
        
        // Set enrollment date to today
        const today = new Date().toISOString().split('T')[0];
        const enrollmentDateField = document.getElementById('enrollmentDate');
        if (enrollmentDateField) {
            enrollmentDateField.value = today;
        }

        // Event listeners
        const nextBtn = document.getElementById('nextBtn');
        const prevBtn = document.getElementById('prevBtn');
        const draftBtn = document.getElementById('draftBtn');
        
        if (nextBtn) {
            nextBtn.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('Next button clicked, current step:', currentStep);
                nextStep();
            });
        } else {
            console.error('Next button not found!');
        }
        
        if (prevBtn) {
            prevBtn.addEventListener('click', function(e) {
                e.preventDefault();
                prevStep();
            });
        }
        
        if (draftBtn) {
            draftBtn.addEventListener('click', function(e) {
                e.preventDefault();
                saveDraft();
            });
        }

        console.log('Enrollment form initialized successfully');
    });

    function nextStep() {
        console.log('nextStep called, validating step', currentStep);
        if (validateCurrentStep()) {
            console.log('Validation passed');
            saveStepData();
            if (currentStep < totalSteps) {
                currentStep++;
                console.log('Moving to step', currentStep);
                updateSteps();
            } else {
                console.log('Final step, showing summary');
                showSummaryModal();
            }
        } else {
            console.log('Validation failed for step', currentStep);
        }
    }

    function showSummaryModal() {
        // Populate summary modal with form data
        const studentId = collegeCode + '-' + String(nextStudentNumber).padStart(5, '0');
        document.getElementById('summaryStudentId').textContent = studentId;
        
        // Personal Information
        const fullName = `${formData.firstName || ''} ${formData.middleName || ''} ${formData.lastName || ''}`.replace(/\s+/g, ' ').trim();
        document.getElementById('summaryFullName').textContent = fullName;
        document.getElementById('summaryDOB').textContent = formatDate(formData.dateOfBirth);
        document.getElementById('summaryPOB').textContent = formData.placeOfBirth || 'N/A';
        document.getElementById('summarySex').textContent = formData.sex || 'N/A';
        document.getElementById('summaryCivilStatus').textContent = formData.status || 'N/A';
        document.getElementById('summaryNationality').textContent = formData.nationality || 'N/A';
        document.getElementById('summaryReligion').textContent = formData.religion || 'N/A';
        
        // Contact Information
        document.getElementById('summaryAddress').textContent = formData.address || 'N/A';
        document.getElementById('summaryPhone').textContent = formData.phone || 'N/A';
        document.getElementById('summaryEmail').textContent = formData.email || 'N/A';
        
        // Guardian Information
        document.getElementById('summaryGuardianName').textContent = formData.guardianName || 'N/A';
        document.getElementById('summaryGuardianPhone').textContent = formData.guardianPhone || 'N/A';
        document.getElementById('summaryGuardianRelationship').textContent = formData.guardianRelationship || 'N/A';
        
        // Academic Information
        document.getElementById('summaryCourse').textContent = formData.course || 'N/A';
        document.getElementById('summaryYear').textContent = formData.year || 'N/A';
        document.getElementById('summaryEnrollmentDate').textContent = formatDate(formData.enrollmentDate);
        
        // Display selected subjects
        let subjectsHtml = '';
        try {
            const subjects = JSON.parse(formData.subjects || '[]');
            if (subjects.length > 0) {
                const totalUnits = subjects.reduce((sum, s) => sum + s.units, 0);
                subjectsHtml = '<div class="flex flex-wrap gap-1">';
                subjects.forEach(s => {
                    subjectsHtml += `<span class="badge badge-outline badge-sm">${s.code}</span>`;
                });
                subjectsHtml += `</div><p class="mt-2 font-semibold text-primary">${subjects.length} subjects (${totalUnits} units)</p>`;
            } else {
                subjectsHtml = '<span class="text-gray-400">No subjects selected</span>';
            }
        } catch (e) {
            subjectsHtml = '<span class="text-gray-400">No subjects selected</span>';
        }
        document.getElementById('summarySubjects').innerHTML = subjectsHtml;
        
        // Show the modal
        document.getElementById('summaryModal').showModal();
    }

    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
    }

    function confirmEnrollment() {
        document.getElementById('summaryModal').close();
        submitEnrollment();
    }

    // Subjects data organized by program and year
    const subjectsData = {
        'Bachelor of Science in Computer Science': {
            'First Year': [
                { code: 'CS101', name: 'Introduction to Programming', units: 3 },
                { code: 'CS103', name: 'Discrete Mathematics', units: 3 },
                { code: 'CS105', name: 'Computer Organization', units: 3 },
                { code: 'GE101', name: 'Understanding the Self', units: 3 },
                { code: 'GE102', name: 'Readings in Philippine History', units: 3 },
                { code: 'GE103', name: 'The Contemporary World', units: 3 },
                { code: 'PE101', name: 'Physical Education 1', units: 2 },
                { code: 'NSTP1', name: 'National Service Training Program 1', units: 3 }
            ],
            'Second Year': [
                { code: 'CS201', name: 'Data Structures', units: 3 },
                { code: 'CS202', name: 'Object-Oriented Programming', units: 3 },
                { code: 'CS203', name: 'Database Systems', units: 3 },
                { code: 'CS204', name: 'Computer Networks', units: 3 },
                { code: 'CS205', name: 'Operating Systems', units: 3 },
                { code: 'GE104', name: 'Mathematics in the Modern World', units: 3 },
                { code: 'GE105', name: 'Purposive Communication', units: 3 },
                { code: 'PE102', name: 'Physical Education 2', units: 2 }
            ],
            'Third Year': [
                { code: 'CS301', name: 'Software Engineering', units: 3 },
                { code: 'CS302', name: 'Web Development', units: 3 },
                { code: 'CS303', name: 'Algorithms and Complexity', units: 3 },
                { code: 'CS304', name: 'Information Security', units: 3 },
                { code: 'CS305', name: 'Mobile Application Development', units: 3 },
                { code: 'CS306', name: 'Artificial Intelligence', units: 3 },
                { code: 'GE106', name: 'Art Appreciation', units: 3 },
                { code: 'GE107', name: 'Science, Technology and Society', units: 3 }
            ],
            'Fourth Year': [
                { code: 'CS401', name: 'Capstone Project 1', units: 3 },
                { code: 'CS402', name: 'Capstone Project 2', units: 3 },
                { code: 'CS403', name: 'Machine Learning', units: 3 },
                { code: 'CS404', name: 'Cloud Computing', units: 3 },
                { code: 'CS405', name: 'Systems Administration', units: 3 },
                { code: 'CS406', name: 'IT Project Management', units: 3 },
                { code: 'OJT', name: 'On-the-Job Training', units: 6 }
            ]
        },
        'Bachelor of Science in Information Technology': {
            'First Year': [
                { code: 'IT101', name: 'Introduction to Information Technology', units: 3 },
                { code: 'IT102', name: 'Computer Programming 1', units: 3 },
                { code: 'IT103', name: 'Computer Hardware Fundamentals', units: 3 },
                { code: 'GE101', name: 'Understanding the Self', units: 3 },
                { code: 'GE102', name: 'Readings in Philippine History', units: 3 },
                { code: 'GE103', name: 'The Contemporary World', units: 3 },
                { code: 'PE101', name: 'Physical Education 1', units: 2 },
                { code: 'NSTP1', name: 'National Service Training Program 1', units: 3 }
            ],
            'Second Year': [
                { code: 'IT201', name: 'Computer Programming 2', units: 3 },
                { code: 'IT202', name: 'Networking Fundamentals', units: 3 },
                { code: 'IT203', name: 'Database Management', units: 3 },
                { code: 'IT204', name: 'Web Systems and Technologies', units: 3 },
                { code: 'IT205', name: 'Systems Analysis and Design', units: 3 },
                { code: 'GE104', name: 'Mathematics in the Modern World', units: 3 },
                { code: 'GE105', name: 'Purposive Communication', units: 3 },
                { code: 'PE102', name: 'Physical Education 2', units: 2 }
            ],
            'Third Year': [
                { code: 'IT301', name: 'Network Administration', units: 3 },
                { code: 'IT302', name: 'Information Assurance and Security', units: 3 },
                { code: 'IT303', name: 'Integrative Programming', units: 3 },
                { code: 'IT304', name: 'System Integration and Architecture', units: 3 },
                { code: 'IT305', name: 'Platform Technologies', units: 3 },
                { code: 'IT306', name: 'Multimedia Systems', units: 3 },
                { code: 'GE106', name: 'Art Appreciation', units: 3 },
                { code: 'GE107', name: 'Science, Technology and Society', units: 3 }
            ],
            'Fourth Year': [
                { code: 'IT401', name: 'Capstone Project 1', units: 3 },
                { code: 'IT402', name: 'Capstone Project 2', units: 3 },
                { code: 'IT403', name: 'Technopreneurship', units: 3 },
                { code: 'IT404', name: 'IT Service Management', units: 3 },
                { code: 'IT405', name: 'Social and Professional Issues in IT', units: 3 },
                { code: 'OJT', name: 'On-the-Job Training', units: 6 }
            ]
        },
        'Bachelor of Arts in Business Administration': {
            'First Year': [
                { code: 'BA101', name: 'Introduction to Business', units: 3 },
                { code: 'BA102', name: 'Basic Economics', units: 3 },
                { code: 'BA103', name: 'Business Mathematics', units: 3 },
                { code: 'GE101', name: 'Understanding the Self', units: 3 },
                { code: 'GE102', name: 'Readings in Philippine History', units: 3 },
                { code: 'GE103', name: 'The Contemporary World', units: 3 },
                { code: 'PE101', name: 'Physical Education 1', units: 2 },
                { code: 'NSTP1', name: 'National Service Training Program 1', units: 3 }
            ],
            'Second Year': [
                { code: 'BA201', name: 'Principles of Management', units: 3 },
                { code: 'BA202', name: 'Financial Accounting', units: 3 },
                { code: 'BA203', name: 'Business Law', units: 3 },
                { code: 'BA204', name: 'Marketing Management', units: 3 },
                { code: 'BA205', name: 'Human Resource Management', units: 3 },
                { code: 'GE104', name: 'Mathematics in the Modern World', units: 3 },
                { code: 'GE105', name: 'Purposive Communication', units: 3 },
                { code: 'PE102', name: 'Physical Education 2', units: 2 }
            ],
            'Third Year': [
                { code: 'BA301', name: 'Financial Management', units: 3 },
                { code: 'BA302', name: 'Operations Management', units: 3 },
                { code: 'BA303', name: 'Business Research Methods', units: 3 },
                { code: 'BA304', name: 'Strategic Management', units: 3 },
                { code: 'BA305', name: 'Business Ethics', units: 3 },
                { code: 'BA306', name: 'Entrepreneurship', units: 3 },
                { code: 'GE106', name: 'Art Appreciation', units: 3 },
                { code: 'GE107', name: 'Science, Technology and Society', units: 3 }
            ],
            'Fourth Year': [
                { code: 'BA401', name: 'Business Policy and Strategy', units: 3 },
                { code: 'BA402', name: 'International Business', units: 3 },
                { code: 'BA403', name: 'Business Thesis 1', units: 3 },
                { code: 'BA404', name: 'Business Thesis 2', units: 3 },
                { code: 'BA405', name: 'Business Simulation', units: 3 },
                { code: 'OJT', name: 'On-the-Job Training', units: 6 }
            ]
        }
    };

    function loadSubjects() {
        const program = document.getElementById('programSelect').value;
        const year = document.getElementById('yearSelect').value;
        const container = document.getElementById('subjectsContainer');
        
        if (!program || !year) {
            container.innerHTML = '<p class="text-gray-500 text-sm text-center py-4">Please select a course/program and year level first</p>';
            document.getElementById('selectedSubjects').value = '';
            return;
        }
        
        const subjects = subjectsData[program]?.[year];
        
        if (!subjects || subjects.length === 0) {
            container.innerHTML = '<p class="text-gray-500 text-sm text-center py-4">No subjects available for this selection</p>';
            document.getElementById('selectedSubjects').value = '';
            return;
        }
        
        // Calculate total units
        const totalUnits = subjects.reduce((sum, s) => sum + s.units, 0);
        
        let html = `
            <div class="flex justify-between items-center mb-3 pb-2 border-b">
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="selectAll" class="checkbox checkbox-primary checkbox-sm" onchange="toggleAllSubjects(this)" checked />
                    <label for="selectAll" class="text-sm font-semibold cursor-pointer">Select All</label>
                </div>
                <div class="badge badge-primary">Total:  <span id="totalUnits">${totalUnits}</span> units</div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
        `;
        
        subjects.forEach((subject, index) => {
            html += `
                <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-100 cursor-pointer border border-gray-200">
                    <input type="checkbox" class="checkbox checkbox-primary checkbox-sm subject-checkbox" 
                           value="${subject.code}" 
                           data-name="${subject.name}" 
                           data-units="${subject.units}"
                           onchange="updateSelectedSubjects()" checked />
                    <div class="flex-1">
                        <span class="font-semibold text-sm text-primary">${subject.code}</span>
                        <span class="text-sm text-gray-700"> - ${subject.name}</span>
                    </div>
                    <span class="badge badge-ghost badge-sm">${subject.units} units</span>
                </label>
            `;
        });
        
        html += '</div>';
        container.innerHTML = html;
        
        // Initialize selected subjects
        updateSelectedSubjects();
    }

    function filterSections() {
        const program = document.getElementById('programSelect').value;
        const year    = document.getElementById('yearSelect').value;
        const sectionSelect = document.getElementById('sectionSelect');

        // Reset dropdown
        sectionSelect.innerHTML = '';

        if (!program || !year) {
            sectionSelect.innerHTML = '<option value="">Select course and year level first</option>';
            return;
        }

        const sections = allSectionsData[program] && allSectionsData[program][year];

        if (!sections || sections.length === 0) {
            sectionSelect.innerHTML = '<option value="">No sections available</option>';
            return;
        }

        const available = sections.filter(sec => sec.count < 30);

        if (available.length === 0) {
            sectionSelect.innerHTML = '<option value="">All sections are full</option>';
            return;
        }

        sectionSelect.innerHTML = '<option value="">Select section</option>';
        available.forEach(sec => {
            const opt = document.createElement('option');
            opt.value       = sec.name;
            opt.textContent = sec.name + ' (' + sec.count + '/30)';
            sectionSelect.appendChild(opt);
        });
    }

    function toggleAllSubjects(selectAllCheckbox) {
        const checkboxes = document.querySelectorAll('.subject-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = selectAllCheckbox.checked;
        });
        updateSelectedSubjects();
    }

    function updateSelectedSubjects() {
        const checkboxes = document.querySelectorAll('.subject-checkbox:checked');
        const selectedSubjects = [];
        let totalUnits = 0;
        
        checkboxes.forEach(cb => {
            selectedSubjects.push({
                code: cb.value,
                name: cb.dataset.name,
                units: parseInt(cb.dataset.units)
            });
            totalUnits += parseInt(cb.dataset.units);
        });
        
        // Update hidden field with JSON
        document.getElementById('selectedSubjects').value = JSON.stringify(selectedSubjects);
        
        // Update total units display
        const totalUnitsEl = document.getElementById('totalUnits');
        if (totalUnitsEl) {
            totalUnitsEl.textContent = totalUnits;
        }
        
        // Update select all checkbox state
        const allCheckboxes = document.querySelectorAll('.subject-checkbox');
        const selectAllCheckbox = document.getElementById('selectAll');
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = checkboxes.length === allCheckboxes.length;
            selectAllCheckbox.indeterminate = checkboxes.length > 0 && checkboxes.length < allCheckboxes.length;
        }
    }

    function prevStep() {
        if (currentStep > 1) {
            saveStepData();
            currentStep--;
            updateSteps();
        }
    }

    function updateSteps() {
        // Hide all steps
        document.querySelectorAll('.form-step').forEach(step => {
            step.classList.add('hidden');
        });

        // Show current step
        document.querySelector(`[data-step="${currentStep}"]`).classList.remove('hidden');

        // Update progress indicator
        for (let i = 1; i <= totalSteps; i++) {
            const stepElement = document.getElementById(`step-${i}`);
            const progressBar = document.getElementById(`progress-${i}`);
            
            if (i < currentStep) {
                // Completed step
                stepElement.classList.add('bg-green-600', 'text-white');
                stepElement.classList.remove('bg-gray-300', 'text-gray-600', 'bg-blue-600');
                if (progressBar) {
                    progressBar.classList.add('bg-green-600');
                    progressBar.classList.remove('bg-gray-300');
                }
            } else if (i === currentStep) {
                // Current step
                stepElement.classList.add('bg-blue-600', 'text-white');
                stepElement.classList.remove('bg-gray-300', 'text-gray-600', 'bg-green-600');
            } else {
                // Upcoming step
                stepElement.classList.add('bg-gray-300', 'text-gray-600');
                stepElement.classList.remove('bg-blue-600', 'text-white', 'bg-green-600');
                if (progressBar) {
                    progressBar.classList.add('bg-gray-300');
                    progressBar.classList.remove('bg-green-600');
                }
            }
        }

        // Update button visibility
        document.getElementById('prevBtn').style.display = currentStep > 1 ? 'block' : 'none';
        document.getElementById('nextBtn').textContent = currentStep === totalSteps ? 'Submit' : 'Next';

        // Add arrow icon back
        if (currentStep < totalSteps) {
            document.getElementById('nextBtn').innerHTML = `
                Next
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            `;
        } else {
            document.getElementById('nextBtn').innerHTML = `
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Submit
            `;
        }

        // Update step indicator
        document.getElementById('stepIndicator').textContent = `Step ${currentStep} of ${totalSteps}`;
        
        // Scroll to top of form
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function validateCurrentStep() {
        console.log('Validating step', currentStep);
        const currentStepElement = document.querySelector(`[data-step="${currentStep}"]`);
        
        if (!currentStepElement) {
            console.error('Step element not found for step', currentStep);
            return false;
        }
        
        const inputs = currentStepElement.querySelectorAll('input[required], select[required], textarea[required]');
        console.log('Found', inputs.length, 'required fields');

        let isValid = true;
        let emptyFields = [];
        
        for (let input of inputs) {
            const value = input.value ? input.value.trim() : '';
            console.log('Field:', input.name, 'Value:', value, 'Valid:', !!value);
            
            if (!value) {
                input.classList.add('input-error', 'border-red-500');
                emptyFields.push(input.name || input.placeholder || 'Unknown field');
                isValid = false;
            } else {
                input.classList.remove('input-error', 'border-red-500');
            }
        }
        
        if (!isValid) {
            console.log('Empty fields:', emptyFields);
            alert('Please fill in all required fields:\n- ' + emptyFields.join('\n- '));
        }
        
        return isValid;
    }

    function saveStepData() {
        const currentStepElement = document.querySelector(`[data-step="${currentStep}"]`);
        const inputs = currentStepElement.querySelectorAll('input, select, textarea');

        inputs.forEach(input => {
            formData[input.name] = input.value;
        });
    }

    // --- LocalStorage Save/Restore for Enrollment Form ---
    const ENROLLMENT_FORM_KEY = 'enrollmentFormData';

    function saveFormToStorage() {
        const allInputs = document.querySelectorAll('form input, form select, form textarea');
        const data = {};
        allInputs.forEach(input => {
            if (input.type === 'checkbox' || input.type === 'radio') {
                data[input.name] = input.checked;
            } else {
                data[input.name] = input.value;
            }
        });
        localStorage.setItem(ENROLLMENT_FORM_KEY, JSON.stringify(data));
    }

    function restoreFormFromStorage() {
        const data = JSON.parse(localStorage.getItem(ENROLLMENT_FORM_KEY) || '{}');
        const allInputs = document.querySelectorAll('form input, form select, form textarea');
        allInputs.forEach(input => {
            if (data.hasOwnProperty(input.name)) {
                if (input.type === 'checkbox' || input.type === 'radio') {
                    input.checked = data[input.name];
                } else {
                    input.value = data[input.name];
                }
                // For selects, trigger change event to cascade dropdowns
                if (input.tagName === 'SELECT') {
                    input.dispatchEvent(new Event('change'));
                }
            }
        });
    }

    function clearFormStorage() {
        localStorage.removeItem(ENROLLMENT_FORM_KEY);
    }

    // Save on every input/select/textarea change
    document.addEventListener('input', function(e) {
        if (e.target.closest('form')) saveFormToStorage();
    });
    document.addEventListener('change', function(e) {
        if (e.target.closest('form')) saveFormToStorage();
    });

    // Restore on page load
    document.addEventListener('DOMContentLoaded', function() {
        restoreFormFromStorage();
    });

    function submitEnrollment() {
        saveStepData();

        // Prepare form data for AJAX submission
        const submitData = new FormData();
        submitData.append('action', 'enroll_student');
        
        // Add all form fields
        for (const key in formData) {
            submitData.append(key, formData[key]);
        }

        // Show loading state
        const nextBtn = document.getElementById('nextBtn');
        nextBtn.disabled = true;
        nextBtn.innerHTML = '<span class="loading loading-spinner loading-sm"></span> Submitting...';

        // Submit via AJAX
        fetch('enrollment.php', {
            method: 'POST',
            body: submitData
        })
        .then(response => response.json())
        .then(data => {
            nextBtn.disabled = false;
            nextBtn.innerHTML = `
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Submit
            `;
            
            if (data.success) {
                console.log('Student enrolled successfully:', data.student);
                
                // Update next student number for subsequent enrollments
                nextStudentNumber++;

                // Show success modal
                document.getElementById('confirmStudentId').textContent = data.student.student_id;
                document.getElementById('confirmStudentName').textContent = `${data.student.first_name} ${data.student.last_name}`;
                document.getElementById('successModal').showModal();
                
                // Clear form data and storage
                formData = {};
                clearFormStorage();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Enrollment Failed',
                    text: data.message || 'An error occurred while enrolling the student.'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            nextBtn.disabled = false;
            nextBtn.innerHTML = `
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Submit
            `;
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to connect to the server. Please try again.'
            });
        });
    }

    function saveDraft() {
        saveStepData();
        localStorage.setItem('enrollment_draft', JSON.stringify({
            data: formData,
            step: currentStep,
            timestamp: new Date().getTime()
        }));
        alert('Draft saved successfully!');
    }

    function resetAndNewEnrollment() {
        formData = {};
        currentStep = 1;
        clearFormStorage();

        // Reset all form inputs
        document.getElementById('enrollmentForm').reset();
        document.getElementById('successModal').close();

        // --- Reset student address dropdowns ---
        const addrProvince  = document.getElementById('addrProvince');
        const addrCity      = document.getElementById('addrCity');
        const addrBarangay  = document.getElementById('addrBarangay');
        addrProvince.innerHTML  = '<option value="">Select Province</option>';
        addrCity.innerHTML      = '<option value="">Select City/Municipality</option>';
        addrBarangay.innerHTML  = '<option value="">Select Barangay</option>';
        addrProvince.disabled = addrCity.disabled = addrBarangay.disabled = true;
        document.getElementById('completeAddress').value = '';

        // --- Reset guardian address dropdowns ---
        const guardProvince  = document.getElementById('guardProvince');
        const guardCity      = document.getElementById('guardCity');
        const guardBarangay  = document.getElementById('guardBarangay');
        guardProvince.innerHTML  = '<option value="">Select Province</option>';
        guardCity.innerHTML      = '<option value="">Select City/Municipality</option>';
        guardBarangay.innerHTML  = '<option value="">Select Barangay</option>';
        guardProvince.disabled = guardCity.disabled = guardBarangay.disabled = true;
        document.getElementById('guardianAddress').value = '';

        // --- Reset subjects container ---
        const subjectsContainer = document.getElementById('subjectsContainer');
        if (subjectsContainer) {
            subjectsContainer.innerHTML = '<p class="text-gray-500 text-sm text-center py-4">Please select a course/program and year level first</p>';
        }
        const selectedSubjects = document.getElementById('selectedSubjects');
        if (selectedSubjects) selectedSubjects.value = '';

        // --- Reset section dropdown ---
        const sectionSelect = document.getElementById('sectionSelect');
        if (sectionSelect) {
            sectionSelect.innerHTML = '<option value="">Select course and year level first</option>';
        }

        // --- Reset intl-tel-input phone fields ---
        const studentPhoneInput  = document.getElementById('studentPhoneInput');
        const guardianPhoneInput = document.getElementById('guardianPhoneInput');
        if (studentPhoneInput)  studentPhoneInput.value  = '';
        if (guardianPhoneInput) guardianPhoneInput.value = '';
        document.getElementById('studentPhoneHidden').value  = '';
        document.getElementById('guardianPhoneHidden').value = '';

        // --- Reset religion Other fields ---
        const religionOther = document.getElementById('religionOther');
        if (religionOther) religionOther.classList.add('hidden');
        const guardianReligionOther = document.getElementById('guardianReligionOther');
        if (guardianReligionOther) guardianReligionOther.classList.add('hidden');

        // Set enrollment date to today
        const today = new Date().toISOString().split('T')[0];
        const enrollmentDateField = document.getElementById('enrollmentDate');
        if (enrollmentDateField) enrollmentDateField.value = today;

        // Update student ID display for next student
        const studentIdDisplay = document.getElementById('studentIdDisplay');
        if (studentIdDisplay) {
            studentIdDisplay.textContent = collegeCode + '-' + String(nextStudentNumber).padStart(5, '0');
        }

        updateSteps();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function redirectToDashboard() {
        window.location.href = '?page=dashboard';
    }

    // -------------------------------------------------------
    // Philippine Standard Geographic Code (PSGC) API
    // Source: https://psgc.cloud — Official PSA data
    // Free, no API key needed, covers all regions/provinces/
    // cities/municipalities/barangays of the Philippines.
    // -------------------------------------------------------
    const PSGC_API = 'https://psgc.cloud/api';

    // Load regions as soon as the address step is visible
    document.addEventListener('DOMContentLoaded', function() {
        loadAddrRegions();
    });

    // Address dropdown functions
    async function loadAddrRegions() {
        const sel = document.getElementById('addrRegion');
        sel.innerHTML = '<option value="">Loading regions...</option>';
        sel.disabled = true;
        try {
            const res = await fetch(`${PSGC_API}/regions/`);
            const regions = await res.json();
            sel.innerHTML = '<option value="">Select Region</option>';
            regions.sort((a, b) => a.name.localeCompare(b.name)).forEach(r => {
                const opt = document.createElement('option');
                opt.value = r.code;
                opt.textContent = r.name;
                sel.appendChild(opt);
            });
            sel.disabled = false;
        } catch (e) {
            sel.innerHTML = '<option value="">Failed to load — check internet</option>';
            sel.disabled = false;
        }
    }

    async function loadAddrProvinces() {
        const regionCode  = document.getElementById('addrRegion').value;
        const provinceSel = document.getElementById('addrProvince');
        const citySel     = document.getElementById('addrCity');
        const barangaySel = document.getElementById('addrBarangay');

        // Reset cascading dropdowns
        provinceSel.innerHTML  = '<option value="">Select Province</option>';
        citySel.innerHTML      = '<option value="">Select City/Municipality</option>';
        barangaySel.innerHTML  = '<option value="">Select Barangay</option>';
        provinceSel.disabled = citySel.disabled = barangaySel.disabled = true;

        if (!regionCode) { updateAddress(); return; }

        provinceSel.innerHTML = '<option value="">Loading provinces...</option>';
        try {
            const res = await fetch(`${PSGC_API}/regions/${regionCode}/provinces/`);
            const provinces = await res.json();

            if (!Array.isArray(provinces) || provinces.length === 0) {
                // Region has no provinces (e.g. NCR) — load cities directly
                provinceSel.innerHTML = '<option value="">— No Province (NCR/direct) —</option>';
                await _loadAddrCitiesByRegion(regionCode);
            } else {
                provinceSel.innerHTML = '<option value="">Select Province</option>';
                provinces.sort((a, b) => a.name.localeCompare(b.name)).forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.code;
                    opt.textContent = p.name;
                    provinceSel.appendChild(opt);
                });
                provinceSel.disabled = false;
            }
        } catch (e) {
            provinceSel.innerHTML = '<option value="">Failed to load provinces</option>';
        }
        updateAddress();
    }

    // Helper: cities directly under a region (used for NCR and similar)
    async function _loadAddrCitiesByRegion(regionCode) {
        const citySel = document.getElementById('addrCity');
        citySel.innerHTML = '<option value="">Loading cities...</option>';
        try {
            const res = await fetch(`${PSGC_API}/regions/${regionCode}/cities-municipalities/`);
            const cities = await res.json();
            citySel.innerHTML = '<option value="">Select City/Municipality</option>';
            cities.sort((a, b) => a.name.localeCompare(b.name)).forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.code;
                opt.textContent = c.name;
                citySel.appendChild(opt);
            });
            citySel.disabled = false;
        } catch (e) {
            citySel.innerHTML = '<option value="">Failed to load cities</option>';
        }
        updateAddress();
    }

    async function loadAddrCities() {
        const provinceCode = document.getElementById('addrProvince').value;
        const citySel      = document.getElementById('addrCity');
        const barangaySel  = document.getElementById('addrBarangay');

        citySel.innerHTML     = '<option value="">Select City/Municipality</option>';
        barangaySel.innerHTML = '<option value="">Select Barangay</option>';
        citySel.disabled = barangaySel.disabled = true;

        if (!provinceCode) { updateAddress(); return; }

        citySel.innerHTML = '<option value="">Loading cities...</option>';
        try {
            const res = await fetch(`${PSGC_API}/provinces/${provinceCode}/cities-municipalities/`);
            const cities = await res.json();
            citySel.innerHTML = '<option value="">Select City/Municipality</option>';
            cities.sort((a, b) => a.name.localeCompare(b.name)).forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.code;
                opt.textContent = c.name;
                citySel.appendChild(opt);
            });
            citySel.disabled = false;
        } catch (e) {
            citySel.innerHTML = '<option value="">Failed to load cities</option>';
        }
        updateAddress();
    }

    async function loadAddrBarangays() {
        const cityCode    = document.getElementById('addrCity').value;
        const barangaySel = document.getElementById('addrBarangay');

        barangaySel.innerHTML = '<option value="">Select Barangay</option>';
        barangaySel.disabled  = true;

        if (!cityCode) { updateAddress(); return; }

        barangaySel.innerHTML = '<option value="">Loading barangays...</option>';
        try {
            const res = await fetch(`${PSGC_API}/cities-municipalities/${cityCode}/barangays/`);
            const barangays = await res.json();
            barangaySel.innerHTML = '<option value="">Select Barangay</option>';
            barangays.sort((a, b) => a.name.localeCompare(b.name)).forEach(b => {
                const opt = document.createElement('option');
                opt.value       = b.name;
                opt.textContent = b.name;
                barangaySel.appendChild(opt);
            });
            barangaySel.disabled = false;
        } catch (e) {
            barangaySel.innerHTML = '<option value="">Failed to load barangays</option>';
        }
        updateAddress();
    }

    function updateAddress() {
        const street = document.getElementById('addrStreet')?.value || '';
        const purok = document.getElementById('addrPurok')?.value || '';
        const barangay = document.getElementById('addrBarangay');
        const city = document.getElementById('addrCity');
        const province = document.getElementById('addrProvince');
        const region = document.getElementById('addrRegion');
        
        const parts = [];
        
        // Add street number first
        if (street.trim()) {
            parts.push(street.trim());
        }
        
        // Add purok/sitio
        if (purok.trim()) {
            parts.push(purok.trim());
        }
        
        // Add barangay
        if (barangay && barangay.value) {
            parts.push('Brgy. ' + barangay.value);
        }
        
        // Add city
        if (city && city.value) {
            const cityText = city.options[city.selectedIndex]?.text;
            if (cityText) parts.push(cityText);
        }
        
        // Add province
        if (province && province.value) {
            const provinceText = province.options[province.selectedIndex]?.text;
            if (provinceText) parts.push(provinceText);
        }
        
        document.getElementById('completeAddress').value = parts.join(', ');
    }

    // -------------------------------------------------------
    // Guardian Address — PSGC API cascade
    // -------------------------------------------------------
    async function loadGuardRegions() {
        const sel = document.getElementById('guardRegion');
        sel.innerHTML = '<option value="">Loading regions...</option>';
        sel.disabled = true;
        try {
            const res = await fetch(`${PSGC_API}/regions/`);
            const regions = await res.json();
            sel.innerHTML = '<option value="">Select Region</option>';
            regions.sort((a, b) => a.name.localeCompare(b.name)).forEach(r => {
                const opt = document.createElement('option');
                opt.value = r.code; opt.textContent = r.name;
                sel.appendChild(opt);
            });
            sel.disabled = false;
        } catch (e) {
            sel.innerHTML = '<option value="">Failed to load — check internet</option>';
            sel.disabled = false;
        }
    }

    async function loadGuardProvinces() {
        const regionCode  = document.getElementById('guardRegion').value;
        const provinceSel = document.getElementById('guardProvince');
        const citySel     = document.getElementById('guardCity');
        const barangaySel = document.getElementById('guardBarangay');
        provinceSel.innerHTML  = '<option value="">Select Province</option>';
        citySel.innerHTML      = '<option value="">Select City/Municipality</option>';
        barangaySel.innerHTML  = '<option value="">Select Barangay</option>';
        provinceSel.disabled = citySel.disabled = barangaySel.disabled = true;
        if (!regionCode) { updateGuardianAddress(); return; }
        provinceSel.innerHTML = '<option value="">Loading provinces...</option>';
        try {
            const res = await fetch(`${PSGC_API}/regions/${regionCode}/provinces/`);
            const provinces = await res.json();
            if (!Array.isArray(provinces) || provinces.length === 0) {
                provinceSel.innerHTML = '<option value="">— No Province (NCR/direct) —</option>';
                await _loadGuardCitiesByRegion(regionCode);
            } else {
                provinceSel.innerHTML = '<option value="">Select Province</option>';
                provinces.sort((a, b) => a.name.localeCompare(b.name)).forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.code; opt.textContent = p.name;
                    provinceSel.appendChild(opt);
                });
                provinceSel.disabled = false;
            }
        } catch (e) {
            provinceSel.innerHTML = '<option value="">Failed to load provinces</option>';
        }
        updateGuardianAddress();
    }

    async function _loadGuardCitiesByRegion(regionCode) {
        const citySel = document.getElementById('guardCity');
        citySel.innerHTML = '<option value="">Loading cities...</option>';
        try {
            const res = await fetch(`${PSGC_API}/regions/${regionCode}/cities-municipalities/`);
            const cities = await res.json();
            citySel.innerHTML = '<option value="">Select City/Municipality</option>';
            cities.sort((a, b) => a.name.localeCompare(b.name)).forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.code; opt.textContent = c.name;
                citySel.appendChild(opt);
            });
            citySel.disabled = false;
        } catch (e) {
            citySel.innerHTML = '<option value="">Failed to load cities</option>';
        }
    }

    async function loadGuardCities() {
        const provinceCode = document.getElementById('guardProvince').value;
        const citySel      = document.getElementById('guardCity');
        const barangaySel  = document.getElementById('guardBarangay');
        citySel.innerHTML     = '<option value="">Select City/Municipality</option>';
        barangaySel.innerHTML = '<option value="">Select Barangay</option>';
        citySel.disabled = barangaySel.disabled = true;
        if (!provinceCode) { updateGuardianAddress(); return; }
        citySel.innerHTML = '<option value="">Loading cities...</option>';
        try {
            const res = await fetch(`${PSGC_API}/provinces/${provinceCode}/cities-municipalities/`);
            const cities = await res.json();
            citySel.innerHTML = '<option value="">Select City/Municipality</option>';
            cities.sort((a, b) => a.name.localeCompare(b.name)).forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.code; opt.textContent = c.name;
                citySel.appendChild(opt);
            });
            citySel.disabled = false;
        } catch (e) {
            citySel.innerHTML = '<option value="">Failed to load cities</option>';
        }
        updateGuardianAddress();
    }

    async function loadGuardBarangays() {
        const cityCode    = document.getElementById('guardCity').value;
        const barangaySel = document.getElementById('guardBarangay');
        barangaySel.innerHTML = '<option value="">Select Barangay</option>';
        barangaySel.disabled = true;
        if (!cityCode) { updateGuardianAddress(); return; }
        barangaySel.innerHTML = '<option value="">Loading barangays...</option>';
        try {
            const res = await fetch(`${PSGC_API}/cities-municipalities/${cityCode}/barangays/`);
            const barangays = await res.json();
            barangaySel.innerHTML = '<option value="">Select Barangay</option>';
            barangays.sort((a, b) => a.name.localeCompare(b.name)).forEach(b => {
                const opt = document.createElement('option');
                opt.value = b.name; opt.textContent = b.name;
                barangaySel.appendChild(opt);
            });
            barangaySel.disabled = false;
        } catch (e) {
            barangaySel.innerHTML = '<option value="">Failed to load barangays</option>';
        }
        updateGuardianAddress();
    }

    function updateGuardianAddress() {
        const barangay = document.getElementById('guardBarangay');
        const city     = document.getElementById('guardCity');
        const province = document.getElementById('guardProvince');
        const parts    = [];
        if (barangay?.value) parts.push('Brgy. ' + barangay.value);
        if (city?.value) { const t = city.options[city.selectedIndex]?.text; if (t) parts.push(t); }
        if (province?.value) { const t = province.options[province.selectedIndex]?.text; if (t) parts.push(t); }
        document.getElementById('guardianAddress').value = parts.join(', ');
    }

    // Copy all student address selections to guardian dropdowns
    async function copyStudentAddressToGuardian() {
        const studentRegion   = document.getElementById('addrRegion')?.value;
        const studentProvince = document.getElementById('addrProvince')?.value;
        const studentCity     = document.getElementById('addrCity')?.value;
        const studentBarangay = document.getElementById('addrBarangay')?.value;
        if (!studentRegion) {
            alert('Please fill in the student address first.');
            return;
        }
        // Cascade: region → provinces
        document.getElementById('guardRegion').value = studentRegion;
        await loadGuardProvinces();
        // Province
        if (studentProvince) {
            document.getElementById('guardProvince').value = studentProvince;
            await loadGuardCities();
        }
        // City
        if (studentCity) {
            document.getElementById('guardCity').value = studentCity;
            await loadGuardBarangays();
        }
        // Barangay
        if (studentBarangay) {
            document.getElementById('guardBarangay').value = studentBarangay;
        }
        updateGuardianAddress();
    }

    // -------------------------------------------------------
    // intl-tel-input — phone number with country flag & validation
    // -------------------------------------------------------
    document.addEventListener('DOMContentLoaded', function() {
        // Load guardian region dropdowns alongside student
        loadGuardRegions();

        const studentPhoneEl  = document.getElementById('studentPhoneInput');
        const guardianPhoneEl = document.getElementById('guardianPhoneInput');

        function syncPhone(itiInstance, hiddenId) {
            const hidden = document.getElementById(hiddenId);
            if (!hidden) return;
            const num = itiInstance.getNumber();
            hidden.value = num || itiInstance.a?.value || '';
        }

        if (studentPhoneEl && window.intlTelInput) {
            const itiStudent = intlTelInput(studentPhoneEl, {
                initialCountry: 'ph',
                preferredCountries: ['ph'],
                separateDialCode: true,
                utilsScript: 'https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/utils.js'
            });
            ['change', 'keyup', 'blur'].forEach(ev =>
                studentPhoneEl.addEventListener(ev, () => syncPhone(itiStudent, 'studentPhoneHidden'))
            );
        }

        if (guardianPhoneEl && window.intlTelInput) {
            const itiGuardian = intlTelInput(guardianPhoneEl, {
                initialCountry: 'ph',
                preferredCountries: ['ph'],
                separateDialCode: true,
                utilsScript: 'https://cdn.jsdelivr.net/npm/intl-tel-input@18.2.1/build/js/utils.js'
            });
            ['change', 'keyup', 'blur'].forEach(ev =>
                guardianPhoneEl.addEventListener(ev, () => syncPhone(itiGuardian, 'guardianPhoneHidden'))
            );
        }
    });
</script>
