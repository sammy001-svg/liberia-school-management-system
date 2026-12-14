<?php
// ============================================================
// ROUTES CONFIGURATION
// ============================================================

// Auth
$router->get('/login',    ['AuthController', 'loginPage']);
$router->post('/login',   ['AuthController', 'loginPost']);
$router->get('/logout',   ['AuthController', 'logout']);
$router->get('/unauthorized', ['AuthController', 'unauthorized']);
$router->get('/account',                  ['AuthController', 'accountPage']);
$router->post('/account/login-details',   ['AuthController', 'updateLoginDetailsPost']);
// Kept so older links and bookmarks still work — both render the same account page.
$router->get('/account/change-password',  ['AuthController', 'changePasswordPage']);
$router->post('/account/change-password', ['AuthController', 'changePasswordPost']);

// Online Application (public, no login required)
$router->get('/apply',         ['AdmissionController', 'applyPage']);
$router->post('/apply/submit', ['AdmissionController', 'applySubmit']);

// ── SCHOOL (High School) ──────────────────────────────────────
$router->get('/school',                     ['SchoolDashboardController', 'index']);
$router->get('/school/dashboard',           ['SchoolDashboardController', 'index']);

$router->get('/school/awards/polls',          ['AwardPollController', 'index']);
$router->post('/school/awards/polls/store',   ['AwardPollController', 'store']);
$router->get('/school/awards/vote',           ['AwardPollController', 'ballots']);
$router->post('/school/awards/vote/{id}',     ['AwardPollController', 'vote']);
$router->get('/school/awards/polls/{id}',     ['AwardPollController', 'show']);
$router->post('/school/awards/polls/{id}/candidates', ['AwardPollController', 'addCandidate']);
$router->post('/school/awards/polls/{id}/candidates/{candidateId}/remove', ['AwardPollController', 'removeCandidate']);
$router->post('/school/awards/polls/{id}/status',  ['AwardPollController', 'status']);
$router->post('/school/awards/polls/{id}/publish', ['AwardPollController', 'publish']);
$router->get('/school/consents',             ['ConsentController', 'index']);
$router->get('/school/consents/form',        ['ConsentController', 'blankForm']);
$router->get('/school/consents/{id}',        ['ConsentController', 'show']);
$router->post('/school/consents/{id}/save',  ['ConsentController', 'save']);
$router->get('/school/students',            ['StudentController', 'index']);
$router->get('/school/students/create',     ['StudentController', 'create']);
$router->post('/school/students/store',     ['StudentController', 'store']);
$router->get('/school/students/bulk-template', ['StudentController', 'bulkTemplate']);
$router->post('/school/students/bulk-upload',  ['StudentController', 'bulkUpload']);
$router->get('/school/students/bulk-credentials', ['StudentController', 'downloadCredentials']);
$router->get('/school/students/export',      ['StudentController', 'exportCsv']);
$router->get('/school/students/returning',  ['StudentController', 'returningSearch']);
$router->get('/school/students/by-class/{classId}', ['StudentController', 'classStudents']);
$router->get('/school/students/{id}/data',  ['StudentController', 'studentData']);
$router->get('/school/students/{id}',       ['StudentController', 'show']);
$router->get('/school/students/{id}/id-card', ['StudentController', 'idCard']);
$router->get('/school/students/{id}/edit',  ['StudentController', 'edit']);
$router->post('/school/students/{id}/update', ['StudentController', 'update']);
$router->post('/school/students/{id}/delete', ['StudentController', 'delete']);
$router->post('/school/students/{id}/reset-pin', ['StudentController', 'resetPin']);
$router->get('/school/students/{id}/reactivate', ['StudentController', 'reactivateForm']);
$router->post('/school/students/{id}/reactivate', ['StudentController', 'reactivate']);
$router->get('/school/students/{id}/transcript', ['DocumentController', 'transcript']);
$router->post('/school/students/{id}/documents/upload', ['DocumentController', 'upload']);
$router->post('/school/documents/{id}/delete', ['DocumentController', 'delete']);

$router->get('/school/admissions',              ['AdmissionController', 'index']);
$router->get('/school/admissions/{id}',         ['AdmissionController', 'show']);
$router->post('/school/admissions/{id}/approve', ['AdmissionController', 'approve']);
$router->post('/school/admissions/{id}/reject',  ['AdmissionController', 'reject']);

$router->get('/school/teachers',            ['TeacherController', 'index']);
$router->get('/school/teachers/create',     ['TeacherController', 'create']);
$router->post('/school/teachers/store',     ['TeacherController', 'store']);
$router->get('/school/teachers/bulk-template', ['TeacherController', 'bulkTemplate']);
$router->post('/school/teachers/bulk-upload',  ['TeacherController', 'bulkUpload']);
$router->get('/school/teachers/{id}',       ['TeacherController', 'show']);
$router->get('/school/teachers/{id}/id-card', ['TeacherController', 'idCard']);
$router->get('/school/teachers/{id}/edit',  ['TeacherController', 'edit']);
$router->post('/school/teachers/{id}/update', ['TeacherController', 'update']);
$router->post('/school/teachers/{id}/delete', ['TeacherController', 'delete']);
$router->post('/school/teachers/{id}/reset-password', ['TeacherController', 'resetPassword']);
$router->post('/school/teachers/{id}/courses/assign', ['TeacherController', 'assignCourse']);
$router->post('/school/teachers/{id}/courses/{courseId}/remove', ['TeacherController', 'removeCourse']);
$router->post('/school/teachers/{id}/courses/{courseId}/reassign', ['TeacherController', 'reassignCourse']);

$router->get('/school/classes',             ['ClassController', 'index']);
$router->get('/school/classes/create',      ['ClassController', 'create']);
$router->post('/school/classes/store',      ['ClassController', 'store']);
$router->get('/school/classes/{id}/edit',   ['ClassController', 'edit']);
$router->post('/school/classes/{id}/update', ['ClassController', 'update']);
$router->post('/school/classes/{id}/delete', ['ClassController', 'delete']);
$router->get('/school/classes/{id}',        ['ClassController', 'show']);

$router->get('/school/attendance',          ['AttendanceController', 'index']);
$router->post('/school/attendance/mark',    ['AttendanceController', 'mark']);
$router->get('/school/attendance/report',   ['AttendanceController', 'report']);

$router->get('/school/timetable',           ['TimetableController', 'index']);
$router->get('/school/timetable/create',    ['TimetableController', 'create']);
$router->post('/school/timetable/store',    ['TimetableController', 'store']);
$router->get('/school/timetable/print',     ['TimetableController', 'printable']);
$router->post('/school/timetable/{id}/update', ['TimetableController', 'update']);
$router->post('/school/timetable/{id}/delete', ['TimetableController', 'deleteEntry']);

$router->get('/school/grades',              ['GradeController', 'index']);
$router->get('/school/grades/enter',        ['GradeController', 'enter']);
$router->post('/school/grades/store',       ['GradeController', 'store']);
$router->get('/school/grades/import',       ['GradeController', 'importGrades']);
$router->post('/school/grades/import',      ['GradeController', 'importGradesRun']);
$router->post('/school/exams/store',        ['GradeController', 'storeExam']);
// Literal /school/grades/... paths must be registered before the {id} wildcard
// below, or "report-cards" is matched as an exam id and the request is silently
// handled by the single-exam publish action instead.
$router->get('/school/grades/marking-periods',       ['GradeController', 'markingPeriods']);
$router->post('/school/grades/marking-periods/setup', ['GradeController', 'setupMarkingPeriods']);
$router->post('/school/grades/marking-periods/names', ['GradeController', 'saveMarkingPeriods']);
$router->get('/school/grades/report-cards/class/{classId}', ['GradeController', 'classReportCards']);
$router->get('/school/grades/period-report/{studentId}', ['GradeController', 'periodReport']);
$router->get('/school/grades/period-reports/class/{classId}', ['GradeController', 'periodReportsClass']);
$router->post('/school/grades/report-cards/publish',  ['GradeController', 'publishReportCards']);
$router->post('/school/grades/submit-approval',  ['GradeController', 'submitForApproval']);
$router->get('/school/grades/approvals',         ['GradeController', 'approvals']);
$router->post('/school/grades/approvals/review', ['GradeController', 'reviewGrades']);
$router->post('/school/classes/{id}/report-style', ['GradeController', 'toggleReportStyle']);
$router->get('/school/grades/promotions',        ['GradeController', 'promotions']);
$router->post('/school/grades/promotions/save',  ['GradeController', 'savePromotions']);
$router->post('/school/grades/{id}/publish', ['GradeController', 'publish']);
$router->post('/school/exams/{id}/report-period', ['GradeController', 'setExamPeriod']);
$router->get('/school/grades/report/{studentId}', ['GradeController', 'report']);
$router->get('/school/grades/report-card/{studentId}', ['GradeController', 'reportCard']);
$router->get('/school/grades/rankings',            ['GradeController', 'rankings']);
$router->get('/school/grades/rankings/bulk-template', ['GradeController', 'bulkTemplateRankings']);
$router->post('/school/grades/rankings/bulk-upload',  ['GradeController', 'bulkUploadRankings']);
$router->get('/school/grades/rankings/export',      ['GradeController', 'exportRankingsCsv']);
$router->get('/school/grades/rankings/print',       ['GradeController', 'printRankings']);

// ── DISCIPLINE ───────────────────────────────────────────────────
$router->get('/school/discipline',              ['DisciplineController', 'index']);
$router->post('/school/discipline/store',       ['DisciplineController', 'store']);
$router->post('/school/discipline/{id}/delete', ['DisciplineController', 'delete']);

// ── CERTIFICATES ─────────────────────────────────────────────────
$router->get('/school/certificates',              ['CertificateController', 'index']);
$router->post('/school/certificates/generate',     ['CertificateController', 'generate']);
$router->post('/school/certificates/bulk-generate', ['CertificateController', 'bulkGenerate']);
$router->post('/school/certificates/issue-selected', ['CertificateController', 'issueSelected']);
$router->post('/school/certificates/issue-staff-selected', ['CertificateController', 'issueToStaffSelected']);
$router->get('/school/certificates/types',          ['CertificateController', 'types']);
$router->post('/school/certificates/types/store',   ['CertificateController', 'storeType']);
$router->post('/school/certificates/types/{id}/update', ['CertificateController', 'updateType']);
$router->post('/school/certificates/types/{id}/delete', ['CertificateController', 'deleteType']);
$router->get('/school/certificates/{id}/print',    ['CertificateController', 'printCertificate']);
$router->post('/school/certificates/{id}/delete',  ['CertificateController', 'delete']);

// ── FINANCIAL SYSTEM (enrollment → bills → payments) ─────────────
$router->get('/school/finance/billing',                      ['BillingController', 'index']);
$router->post('/school/finance/billing/save',                ['BillingController', 'save']);
$router->post('/school/finance/billing/copy',                ['BillingController', 'copy']);
$router->post('/school/finance/billing/move',                ['BillingController', 'move']);
$router->post('/school/finance/billing/fix-lists',           ['BillingController', 'fixLists']);
$router->post('/school/finance/billing/rebuild-year',        ['BillingController', 'rebuildYear']);
$router->post('/school/finance/billing/carry-forward',       ['BillingController', 'carryForward']);
$router->post('/school/finance/billing/descriptions/merge',  ['BillingController', 'mergeDescriptions']);
$router->post('/school/finance/billing/types',               ['BillingController', 'saveTypes']);
$router->get('/school/finance/enrollment',                   ['EnrollmentController', 'index']);
$router->post('/school/finance/enrollment/store',            ['EnrollmentController', 'store']);
$router->post('/school/finance/enrollment/bulk',             ['EnrollmentController', 'bulk']);
$router->post('/school/finance/enrollment/{id}/update',      ['EnrollmentController', 'update']);
$router->post('/school/finance/enrollment/{id}/withdraw',    ['EnrollmentController', 'withdraw']);
$router->get('/school/finance/fees-payment',                 ['FeePaymentController', 'show']);
$router->post('/school/finance/fees-payment/store',          ['FeePaymentController', 'store']);
$router->post('/school/finance/fees-payment/recalculate',    ['FeePaymentController', 'recalculate']);
$router->get('/school/finance/fees-payment/receipts',        ['FeePaymentController', 'receipts']);
$router->get('/school/finance/payment-approvals',            ['FeePaymentController', 'approvals']);
$router->get('/school/finance/payments/{id}/receipt',        ['FeePaymentController', 'receipt']);
$router->post('/school/finance/payments/{id}/cancel',        ['FeePaymentController', 'cancel']);
$router->post('/school/finance/payments/{id}/approve',       ['FeePaymentController', 'approve']);
$router->post('/school/finance/payments/{id}/reject',        ['FeePaymentController', 'reject']);
$router->get('/school/finance/expenses/export',              ['ExpenseController', 'exportCsv']);
$router->post('/school/finance/expenses/{id}/update',        ['ExpenseController', 'update']);
$router->post('/school/finance/expenses/{id}/cancel',        ['ExpenseController', 'cancel']);
$router->post('/school/finance/expenses/{id}/decide',        ['ExpenseController', 'decide']);
$router->get('/school/finance/expense-approvals',            ['ExpenseController', 'approvals']);
$router->get('/school/finance/collections',                  ['CollectionController', 'index']);
$router->post('/school/finance/collections/store',           ['CollectionController', 'store']);
$router->post('/school/finance/collections/{id}/cancel',     ['CollectionController', 'cancel']);
$router->post('/school/finance/collections/{id}/settle',     ['CollectionController', 'settle']);
$router->get('/school/finance/collections/{id}/receipt',     ['CollectionController', 'receipt']);
$router->get('/school/finance/arrears-collection',           ['ArrearsController', 'collection']);
$router->post('/school/finance/invoices/{id}/write-off',     ['ArrearsController', 'writeOff']);
$router->get('/school/finance/arrears-overrides',            ['ArrearsController', 'overrides']);
$router->post('/school/finance/arrears-overrides/{id}/decide', ['ArrearsController', 'decide']);
$router->get('/school/finance/profit-loss',                  ['FinancialRecordsController', 'profitLoss']);
$router->get('/school/finance/statements',                   ['FinancialRecordsController', 'statements']);
$router->get('/school/finance/daily-receipts',               ['FinancialRecordsController', 'dailyReceipts']);
$router->get('/school/finance/audit',                        ['FinancialRecordsController', 'audit']);
$router->get('/school/finance/sponsorships',                 ['SponsorshipController', 'index']);
$router->post('/school/finance/sponsorships/schemes/save',   ['SponsorshipController', 'saveScheme']);
$router->post('/school/finance/sponsorships/sponsor',        ['SponsorshipController', 'sponsor']);
$router->post('/school/finance/sponsorships/{id}/end',       ['SponsorshipController', 'end']);
$router->get('/school/finance/sponsorships/{id}',            ['SponsorshipController', 'show']);
// ── ACCOUNTS: where the school's money actually sits ─────────────
// Literal paths first, so /accounts/transactions isn't eaten by /accounts/{id}.
$router->get('/school/finance/accounts',                     ['AccountController', 'index']);
$router->get('/school/finance/accounts/transactions',        ['AccountController', 'transactions']);
$router->get('/school/finance/accounts/balance-sheet',       ['AccountController', 'balanceSheet']);
$router->get('/school/finance/accounts/export',              ['AccountController', 'export']);
$router->get('/school/finance/accounts/print',               ['AccountController', 'printable']);
$router->post('/school/finance/accounts/save',               ['AccountController', 'save']);
$router->post('/school/finance/accounts/transfer',           ['AccountController', 'transfer']);
$router->post('/school/finance/accounts/transfers/{id}/cancel', ['AccountController', 'cancelTransfer']);
$router->post('/school/finance/accounts/{id}/toggle',        ['AccountController', 'toggle']);
$router->get('/school/finance/accounts/{id}',                ['AccountController', 'statement']);

$router->get('/school/finance/settings',                     ['FinanceSettingsController', 'index']);
$router->post('/school/finance/settings/save',               ['FinanceSettingsController', 'save']);
$router->post('/school/finance/settings/categories',         ['FinanceSettingsController', 'saveCategories']);
$router->post('/school/finance/settings/categories/merge',   ['FinanceSettingsController', 'merge']);
$router->get('/school/payroll',                              ['PayrollController', 'index']);
$router->post('/school/payroll/profiles/save',               ['PayrollController', 'saveProfile']);
$router->post('/school/payroll/components/save',             ['PayrollController', 'saveComponent']);
$router->post('/school/payroll/components/{id}/delete',      ['PayrollController', 'deleteComponent']);
$router->post('/school/payroll/taxes/save',                  ['PayrollController', 'saveTax']);
$router->post('/school/payroll/taxes/{id}/delete',           ['PayrollController', 'deleteTax']);
$router->post('/school/payroll/calculate',                   ['PayrollController', 'calculate']);
$router->post('/school/payroll/action',                      ['PayrollController', 'action']);
$router->get('/school/payroll/export',                       ['PayrollController', 'exportCsv']);
$router->get('/school/payroll/payslips/{id}',                ['PayrollController', 'payslip']);
$router->get('/school/my-payroll',                           ['PayrollController', 'mine']);
$router->get('/school/finance',             ['FinancialRecordsController', 'overview']);
$router->get('/school/finance/expenses',    ['ExpenseController', 'index']);
$router->post('/school/finance/expenses/store', ['ExpenseController', 'store']);
$router->get('/school/finance/bus-billing',  ['BusBillingController', 'index']);
$router->post('/school/finance/bus-billing/generate', ['BusBillingController', 'generate']);
// Pages of the finance module that the financial system replaced: old links and
// bookmarks land on the page that does the same job now.
foreach (['/school/finance/invoices', '/school/finance/invoices/create', '/school/finance/invoices/{id}/print', '/school/finance/payments',
          '/school/finance/fees', '/school/finance/collection', '/school/finance/reports', '/school/finance/reports/print',
          '/school/finance/arrears', '/school/finance/scholarships',
          '/school/hr/payroll', '/school/hr/payroll/{id}/payslip'] as $legacy) {
    $router->get($legacy, ['FinancialRecordsController', 'legacy']);
}
// ── BUDGETS ──────────────────────────────────────────────────────
// Literal paths first so /budgets/store isn't captured by the {id} wildcard.
$router->get('/school/finance/budgets',                       ['BudgetController', 'index']);
$router->post('/school/finance/budgets/store',                ['BudgetController', 'store']);
$router->get('/school/finance/incomes',                       ['CollectionController', 'index']);
$router->post('/school/finance/budget-lines/{id}/delete',     ['BudgetController', 'deleteLine']);
$router->get('/school/finance/budgets/manage',               ['BudgetController', 'manage']);
$router->get('/school/finance/budgets/{id}',                  ['BudgetController', 'show']);
$router->post('/school/finance/budgets/{id}/delete',          ['BudgetController', 'delete']);
$router->post('/school/finance/budgets/{id}/status',          ['BudgetController', 'updateStatus']);
$router->post('/school/finance/budgets/{id}/lines/store',     ['BudgetController', 'storeLine']);

// ── SCHOOL STORE ────────────────────────────────────────────────
// Literal paths precede the {id} routes so "sales"/"items" are never matched as ids.
$router->get('/school/store',                       ['StoreController', 'items']);
$router->get('/school/store/items',                 ['StoreController', 'items']);
$router->post('/school/store/items/store',          ['StoreController', 'storeItem']);
$router->post('/school/store/stock/adjust',         ['StoreController', 'adjustStock']);
$router->get('/school/store/sell',                  ['StoreController', 'sell']);
$router->get('/school/store/sales',                 ['StoreController', 'sales']);
$router->post('/school/store/sales/store',          ['StoreController', 'storeSale']);
$router->get('/school/store/reports',               ['StoreController', 'reports']);
$router->post('/school/store/items/{id}/update',    ['StoreController', 'updateItem']);
$router->get('/school/store/items/{id}/movements',  ['StoreController', 'movements']);
$router->get('/school/store/sales/{id}/receipt',    ['StoreController', 'receipt']);
$router->post('/school/store/sales/{id}/void',      ['StoreController', 'voidSale']);


// ── SCHOOL BUS / TRANSPORT ───────────────────────────────────────
$router->get('/school/transport/buses',            ['BusController', 'buses']);
$router->post('/school/transport/buses/store',      ['BusController', 'storeBus']);
$router->post('/school/transport/buses/{id}/update', ['BusController', 'updateBus']);
$router->post('/school/transport/buses/{id}/delete', ['BusController', 'deleteBus']);

$router->get('/school/transport/drivers',            ['BusController', 'drivers']);
$router->post('/school/transport/drivers/store',      ['BusController', 'storeDriver']);
$router->post('/school/transport/drivers/{id}/update', ['BusController', 'updateDriver']);
$router->post('/school/transport/drivers/{id}/delete', ['BusController', 'deleteDriver']);

$router->get('/school/transport/routes',            ['BusController', 'routes']);
$router->post('/school/transport/routes/store',      ['BusController', 'storeRoute']);
$router->post('/school/transport/routes/{id}/update', ['BusController', 'updateRoute']);
$router->post('/school/transport/routes/{id}/delete', ['BusController', 'deleteRoute']);
$router->get('/school/transport/routes/{id}/students', ['BusController', 'routeStudents']);
$router->post('/school/transport/routes/{id}/students/assign', ['BusController', 'assignStudent']);
$router->post('/school/transport/routes/{id}/students/{studentId}/unassign', ['BusController', 'unassignStudent']);

$router->get('/school/parents',             ['ParentController', 'index']);
$router->get('/school/parents/create',      ['ParentController', 'create']);
$router->post('/school/parents/store',      ['ParentController', 'store']);
$router->get('/school/parents/bulk-template', ['ParentController', 'bulkTemplate']);
$router->post('/school/parents/bulk-upload',  ['ParentController', 'bulkUpload']);
$router->get('/school/parents/{id}',        ['ParentController', 'show']);
$router->get('/school/parents/{id}/edit',   ['ParentController', 'edit']);
$router->post('/school/parents/{id}/update', ['ParentController', 'update']);
$router->post('/school/parents/{id}/delete', ['ParentController', 'delete']);
$router->post('/school/parents/{id}/children/link', ['ParentController', 'linkChild']);
$router->post('/school/parents/{id}/children/{studentId}/unlink', ['ParentController', 'unlinkChild']);

$router->get('/school/announcements',       ['AnnouncementController', 'index']);
$router->get('/school/announcements/create', ['AnnouncementController', 'create']);
$router->post('/school/announcements/store', ['AnnouncementController', 'store']);
$router->post('/school/announcements/{id}/delete', ['AnnouncementController', 'delete']);

$router->get('/school/messages',            ['MessageController', 'index']);
$router->get('/school/messages/compose',    ['MessageController', 'compose']);
$router->post('/school/messages/send',      ['MessageController', 'send']);
$router->get('/school/messages/{id}',       ['MessageController', 'show']);
$router->post('/school/messages/{id}/delete', ['MessageController', 'delete']);

$router->get('/school/settings',            ['SchoolSettingsController', 'index']);
$router->post('/school/settings/update',    ['SchoolSettingsController', 'update']);
// Literal paths before the {id} routes so "store" is never matched as an id.
$router->get('/school/settings/login-slides',        ['LoginSlideController', 'index']);
$router->post('/school/settings/login-slides/store', ['LoginSlideController', 'store']);
$router->post('/school/settings/login-slides/{id}/update',  ['LoginSlideController', 'update']);
$router->post('/school/settings/login-slides/{id}/delete',  ['LoginSlideController', 'delete']);
$router->post('/school/settings/login-slides/{id}/toggle',  ['LoginSlideController', 'toggle']);
$router->post('/school/settings/login-slides/{id}/reorder', ['LoginSlideController', 'reorder']);

// ── WEBSITE (public site editor) ────────────────────────────────
// Literal paths before the {type}/{id} routes so "store" is never matched as an id.
$router->get('/school/website',                     ['WebsiteAdminController', 'index']);
$router->post('/school/website/toggle',             ['WebsiteAdminController', 'toggle']);
$router->get('/school/website/pages/{page}',        ['WebsiteAdminController', 'editPage']);
$router->post('/school/website/pages/{page}/save',  ['WebsiteAdminController', 'savePage']);
$router->post('/school/website/pages/{page}/reset', ['WebsiteAdminController', 'resetPage']);
$router->get('/school/website/news',                ['WebsiteAdminController', 'posts']);
$router->post('/school/website/news/store',         ['WebsiteAdminController', 'storePost']);
$router->post('/school/website/news/{id}/update',   ['WebsiteAdminController', 'updatePost']);
$router->get('/school/website/gallery',             ['WebsiteAdminController', 'gallery']);
$router->post('/school/website/gallery/store',      ['WebsiteAdminController', 'storeGallery']);
$router->post('/school/website/gallery/{id}/update', ['WebsiteAdminController', 'updateGallery']);
$router->get('/school/website/leaders',             ['WebsiteAdminController', 'leaders']);
$router->post('/school/website/leaders/store',      ['WebsiteAdminController', 'storeLeader']);
$router->post('/school/website/leaders/{id}/update', ['WebsiteAdminController', 'updateLeader']);
$router->get('/school/website/awards',               ['WebsiteAdminController', 'awards']);
$router->post('/school/website/awards/store',        ['WebsiteAdminController', 'storeAward']);
$router->post('/school/website/awards/{id}/update',  ['WebsiteAdminController', 'updateAward']);
$router->post('/school/website/{type}/{id}/delete',  ['WebsiteAdminController', 'deleteItem']);
$router->post('/school/website/{type}/{id}/toggle',  ['WebsiteAdminController', 'toggleItem']);
$router->post('/school/website/{type}/{id}/reorder', ['WebsiteAdminController', 'reorderItem']);

// ── DEPARTMENTS & COURSES (used by Teachers, Grades, Timetable) ──
$router->get('/school/departments',         ['AcademicsController', 'departments']);
$router->get('/school/departments/create',  ['AcademicsController', 'createDepartment']);
$router->post('/school/departments/store',  ['AcademicsController', 'storeDepartment']);
$router->post('/school/departments/{id}/update', ['AcademicsController', 'updateDepartment']);
$router->post('/school/departments/{id}/delete', ['AcademicsController', 'deleteDepartment']);

$router->get('/school/courses',             ['AcademicsController', 'courses']);
$router->get('/school/courses/create',      ['AcademicsController', 'createCourse']);
$router->post('/school/courses/store',      ['AcademicsController', 'storeCourse']);
$router->post('/school/courses/{id}/update', ['AcademicsController', 'updateCourse']);
$router->post('/school/courses/{id}/delete', ['AcademicsController', 'deleteCourse']);

// ── ACADEMIC YEARS & TERMS ──────────────────────────────────────
$router->get('/school/academic-years',        ['AcademicController', 'index']);
$router->post('/school/academic-years/store', ['AcademicController', 'storeYear']);
$router->post('/school/academic-years/{id}/update', ['AcademicController', 'updateYear']);
$router->post('/school/academic-years/{id}/delete', ['AcademicController', 'deleteYear']);
$router->post('/school/terms/store',          ['AcademicController', 'storeTerm']);

// ── HOMEWORK ─────────────────────────────────────────────────────
$router->get('/school/homework',                       ['HomeworkController', 'index']);
$router->post('/school/homework/store',                ['HomeworkController', 'store']);
$router->post('/school/homework/{id}/delete',           ['HomeworkController', 'delete']);
$router->get('/school/homework/{id}/submissions',       ['HomeworkController', 'submissions']);
$router->post('/school/homework/submissions/{id}/grade', ['HomeworkController', 'grade']);

// ── ONLINE CLASSES ───────────────────────────────────────────────
$router->get('/school/online-classes',                     ['OnlineClassController', 'index']);
$router->post('/school/online-classes/store',              ['OnlineClassController', 'store']);
$router->post('/school/online-classes/{id}/delete',        ['OnlineClassController', 'delete']);
$router->post('/school/online-classes/{id}/cancel',        ['OnlineClassController', 'cancel']);
$router->get('/school/online-classes/{id}/attendance',     ['OnlineClassController', 'attendance']);
$router->post('/school/online-classes/{id}/attendance/mark', ['OnlineClassController', 'markAttendance']);

// ── ONLINE EXAMS ─────────────────────────────────────────────────
$router->get('/school/online-exams',                          ['OnlineExamController', 'index']);
$router->post('/school/online-exams/store',                   ['OnlineExamController', 'store']);
$router->post('/school/online-exams/{id}/delete',              ['OnlineExamController', 'delete']);
$router->post('/school/online-exams/{id}/publish',             ['OnlineExamController', 'publish']);
$router->get('/school/online-exams/{id}/questions',            ['OnlineExamController', 'questions']);
$router->post('/school/online-exams/{id}/questions/store',     ['OnlineExamController', 'storeQuestion']);
$router->post('/school/online-exams/{id}/questions/{qid}/delete', ['OnlineExamController', 'deleteQuestion']);
$router->get('/school/online-exams/{id}/results',              ['OnlineExamController', 'results']);

// -- MAKE-UP EXAMS (an online exam sat only by the students who missed the original)
$router->get('/school/makeup-exams',                              ['MakeupExamController', 'index']);
$router->post('/school/makeup-exams/store',                       ['MakeupExamController', 'store']);
$router->get('/school/makeup-exams/{id}/questions',               ['MakeupExamController', 'questions']);
$router->post('/school/makeup-exams/{id}/questions/store',        ['MakeupExamController', 'storeQuestion']);
$router->post('/school/makeup-exams/{id}/questions/{qid}/delete', ['MakeupExamController', 'deleteQuestion']);
$router->post('/school/makeup-exams/{id}/students/add',           ['MakeupExamController', 'addStudent']);
$router->post('/school/makeup-exams/{id}/students/{sid}/remove',  ['MakeupExamController', 'removeStudent']);
$router->post('/school/makeup-exams/{id}/students/{sid}/reset',   ['MakeupExamController', 'resetAttempt']);
$router->post('/school/makeup-exams/{id}/publish',                ['MakeupExamController', 'publish']);
$router->post('/school/makeup-exams/{id}/update',                 ['MakeupExamController', 'update']);
$router->post('/school/makeup-exams/{id}/delete',                 ['MakeupExamController', 'delete']);
$router->get('/school/makeup-exams/{id}',                         ['MakeupExamController', 'show']);

// ── STUDENT PORTAL ──────────────────────────────────────────────
$router->get('/student/dashboard',          ['StudentPortalController', 'dashboard']);
$router->get('/student/timetable',          ['StudentPortalController', 'timetable']);
$router->get('/student/grades',             ['StudentPortalController', 'grades']);
$router->get('/student/materials',          ['StudentPortalController', 'materials']);
$router->get('/student/homework',           ['StudentPortalController', 'homework']);
$router->post('/student/homework/{id}/submit', ['StudentPortalController', 'submitHomework']);
$router->get('/student/online-classes',     ['StudentPortalController', 'onlineClasses']);
$router->get('/student/exams',              ['StudentPortalController', 'exams']);
$router->get('/student/exams/{id}/take',    ['StudentPortalController', 'takeExam']);
$router->post('/student/exams/{id}/submit', ['StudentPortalController', 'submitExam']);
$router->get('/student/exams/{id}/result',  ['StudentPortalController', 'examResult']);
$router->get('/student/makeup-exams',       ['StudentPortalController', 'makeupExams']);
$router->get('/student/fees',               ['StudentPortalController', 'fees']);
$router->get('/student/receipts',           ['StudentPortalController', 'receipts']);
$router->get('/student/receipts/{id}',      ['StudentPortalController', 'receipt']);

// ── PARENT PORTAL ───────────────────────────────────────────────
$router->get('/parent/dashboard',           ['ParentPortalController', 'dashboard']);
$router->get('/parent/student/{id}',        ['ParentPortalController', 'viewChild']);
$router->get('/parent/student/{id}/report-card', ['ParentPortalController', 'reportCard']);
$router->get('/parent/consent',             ['ParentPortalController', 'consent']);
$router->post('/parent/consent/save',       ['ParentPortalController', 'saveConsent']);
$router->get('/parent/finance',             ['ParentPortalController', 'finance']);
$router->get('/parent/receipts',            ['ParentPortalController', 'receipts']);
$router->get('/parent/receipts/{id}',       ['ParentPortalController', 'receipt']);

// ── HR & PAYROLL ────────────────────────────────────────────────
$router->get('/school/staff/export',        ['StaffController', 'exportCsv']);
$router->get('/school/staff',               ['StaffController', 'index']);
$router->post('/school/staff/store',        ['StaffController', 'store']);
$router->get('/school/staff/{id}/edit',     ['StaffController', 'edit']);
$router->post('/school/staff/{id}/update',  ['StaffController', 'update']);
$router->post('/school/staff/{id}/delete',  ['StaffController', 'delete']);
$router->post('/school/staff/{id}/reset-password', ['StaffController', 'resetPassword']);

// ── ROLES & PERMISSIONS ─────────────────────────────────────────
$router->get('/school/roles',               ['RoleController', 'index']);
$router->get('/school/roles/create',        ['RoleController', 'create']);
$router->post('/school/roles/store',        ['RoleController', 'store']);
$router->get('/school/roles/users',         ['RoleController', 'usersIndex']);
$router->post('/school/roles/assign-user',  ['RoleController', 'assignUser']);
$router->get('/school/roles/{id}/edit',     ['RoleController', 'edit']);
// ── LOGIN ACCOUNTS (email / username / password for any account) ─
$router->get('/school/users',                        ['UserAccountController', 'index']);
$router->post('/school/users/{id}/credentials',      ['UserAccountController', 'updateCredentials']);
$router->post('/school/users/{id}/password',         ['UserAccountController', 'setPassword']);
$router->post('/school/users/{id}/generate-password', ['UserAccountController', 'generatePassword']);
$router->post('/school/roles/{id}/copy-permissions', ['RoleController', 'copyPermissions']);
$router->post('/school/roles/{id}/update',  ['RoleController', 'update']);
$router->post('/school/roles/{id}/delete',  ['RoleController', 'delete']);
$router->get('/school/hr/leaves',           ['HRController', 'leaves']);
$router->post('/school/hr/leaves/approve',  ['HRController', 'approveLeave']);

// ── MY LEAVE (self-service, any staff-panel user) ────────────────
$router->get('/school/my-leave',            ['LeaveController', 'index']);
$router->post('/school/my-leave/apply',     ['LeaveController', 'store']);

// ── INVENTORY & LIBRARY ─────────────────────────────────────────
$router->get('/school/inventory',           ['InventoryController', 'index']);
$router->post('/school/inventory/store',    ['InventoryController', 'store']);
$router->get('/school/library',             ['InventoryController', 'library']);
$router->post('/school/library/store',      ['InventoryController', 'storeBook']);
$router->get('/school/library/bulk-template', ['InventoryController', 'bulkTemplateBooks']);
$router->post('/school/library/bulk-upload',  ['InventoryController', 'bulkUploadBooks']);
$router->get('/school/library/loans',       ['InventoryController', 'loans']);
$router->post('/school/library/issue',      ['InventoryController', 'issueBook']);
$router->post('/school/library/loans/{id}/return', ['InventoryController', 'returnBook']);

// ── ANALYTICS ───────────────────────────────────────────────────
$router->get('/school/analytics',           ['AnalyticsController', 'index']);
$router->get('/school/analytics/student/{id}', ['AnalyticsController', 'studentGrowth']);
$router->get('/school/analytics/attendance', ['AnalyticsController', 'attendanceHeatmap']);

// ── PUBLIC WEBSITE ──────────────────────────────────────────────
// Every page redirects to /login while the website is switched off in School
// Settings, so "/" keeps its old behaviour (the login page) until it is turned on.
$router->get('/',                ['WebsiteController', 'home']);
$router->get('/about-us',        ['WebsiteController', 'about']);
$router->get('/our-leadership',  ['WebsiteController', 'leadership']);
$router->get('/student-life',    ['WebsiteController', 'studentLife']);
$router->get('/divisions',       ['WebsiteController', 'divisions']);
$router->get('/early-childhood', ['WebsiteController', 'earlyChildhood']);
$router->get('/elementary',      ['WebsiteController', 'elementary']);
$router->get('/junior-high',     ['WebsiteController', 'juniorHigh']);
$router->get('/senior-high',     ['WebsiteController', 'seniorHigh']);
$router->get('/admissions',      ['WebsiteController', 'admissions']);
$router->get('/academy-news',    ['WebsiteController', 'news']);
$router->get('/academy-news/{id}', ['WebsiteController', 'newsPost']);
$router->get('/recognition',     ['WebsiteController', 'recognition']);
$router->get('/sponsorship',     ['WebsiteController', 'sponsorship']);
