

<?php $showPublicNavbar = true; ?>

<?php $__env->startSection('title', 'Apply for a Loan'); ?>

<?php $__env->startSection('content'); ?>
<style>
    .application-card { border: 0; border-radius: 1.25rem; box-shadow: 0 1rem 3rem rgba(15, 23, 42, .12); }
    .application-section { margin-top: 2rem; }
    .application-section-title { background: #0d3b66; color: #fff; padding: .85rem 1rem; text-align: center; border-radius: .25rem; font-size: 1.1rem; }
    .application-card .form-control, .application-card .form-select { min-height: 48px; }
    .upload-box { display: block; padding: 1.25rem; border: 1px dashed #8290a1; border-radius: .5rem; background: #f8fafc; }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="card application-card p-4 p-md-5">
                <div class="mb-4">
                    <h1 class="h2 mb-2">Loan Application</h1>
                    <p class="text-muted mb-0">Complete each section and upload the supporting documents to submit your application.</p>
                </div>

                <?php if($collateralFormDocument): ?>
                    <div class="alert alert-info">
                        <strong>Before you apply:</strong>
                        <a class="fw-semibold" href="<?php echo e(route('loan.collateral-form.download')); ?>">Download the collateral consent form</a>,
                        complete and sign it, then upload it with your supporting documents below.
                    </div>
                <?php endif; ?>

                <div class="alert alert-warning small">
                    <strong>Please note:</strong> Loans are for one month and are payable at month end. The interest rate is 30% per month and the processing fee is K100.
                </div>

                <?php if($errors->any()): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong>Please correct the following:</strong>
                        <ul class="mb-0 mt-2">
                            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="loan-application-form" method="POST" action="<?php echo e(route('loan.store')); ?>" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>

                    <section class="application-section mt-0">
                        <h2 class="application-section-title">01. Applicant Details</h2>
                        <div class="row g-3 mt-1">
                            <div class="col-12"><span class="form-label">Applicant Name <span class="text-danger">*</span></span></div>
                            <div class="col-md-6">
                                <label class="form-label" for="first_name">First Name</label>
                                <input id="first_name" type="text" name="first_name" value="<?php echo e(old('first_name')); ?>" class="form-control" maxlength="30" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="last_name">Last Name</label>
                                <input id="last_name" type="text" name="last_name" value="<?php echo e(old('last_name')); ?>" class="form-control" maxlength="30" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                                <input id="email" type="email" name="email" value="<?php echo e(old('email')); ?>" class="form-control" maxlength="100" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="contacts">Phone Number <span class="text-danger">*</span></label>
                                <input id="contacts" type="text" name="contacts" value="<?php echo e(old('contacts')); ?>" class="form-control" placeholder="+260 ..." maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                            </div>
                            <div class="col-12"><span class="form-label">Residential Address <span class="text-danger">*</span></span></div>
                            <div class="col-12">
                                <label class="form-label" for="residential_address">Street Address</label>
                                <input id="residential_address" type="text" name="residential_address" value="<?php echo e(old('residential_address')); ?>" class="form-control" maxlength="100" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="residential_address_line_2">Street Address Line 2</label>
                                <input id="residential_address_line_2" type="text" name="residential_address_line_2" value="<?php echo e(old('residential_address_line_2')); ?>" class="form-control" maxlength="30">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="city">City <span class="text-danger">*</span></label>
                                <input id="city" type="text" name="city" value="<?php echo e(old('city')); ?>" class="form-control" maxlength="20" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="state">State / Province <span class="text-danger">*</span></label>
                                <input id="state" type="text" name="state" value="<?php echo e(old('state')); ?>" class="form-control" maxlength="20" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="zip_code">Zip Code</label>
                                <input id="zip_code" type="text" name="zip_code" value="<?php echo e(old('zip_code')); ?>" maxlength="5" class="form-control" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="country">Country <span class="text-danger">*</span></label>
                                <input id="country" type="text" name="country" value="<?php echo e(old('country', 'Zambia')); ?>" class="form-control" maxlength="20" required>
                            </div>
                            <div class="col-12"><span class="form-label">Next of Kin <span class="text-danger">*</span></span></div>
                            <div class="col-md-6">
                                <label class="form-label" for="next_of_kin_first_name">First Name</label>
                                <input id="next_of_kin_first_name" type="text" name="next_of_kin_first_name" value="<?php echo e(old('next_of_kin_first_name')); ?>" class="form-control" maxlength="30" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="next_of_kin_last_name">Last Name</label>
                                <input id="next_of_kin_last_name" type="text" name="next_of_kin_last_name" value="<?php echo e(old('next_of_kin_last_name')); ?>" class="form-control" maxlength="30" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="next_of_kin_phone">Phone Number</label>
                                <input id="next_of_kin_phone" type="text" name="next_of_kin_phone" value="<?php echo e(old('next_of_kin_phone')); ?>" class="form-control" maxlength="10" maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="next_of_kin_relationship">Relationship</label>
                                <select id="next_of_kin_relationship" name="next_of_kin_relationship" class="form-select" required>
                                    <option value="">Please select</option>
                                    <?php $__currentLoopData = ['Spouse', 'Parent', 'Sibling', 'Child', 'Relative', 'Friend', 'Other']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $relationship): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($relationship); ?>" <?php if(old('next_of_kin_relationship') === $relationship): echo 'selected'; endif; ?>><?php echo e($relationship); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        </div>
                    </section>

                    <section class="application-section">
                        <h2 class="application-section-title">02. Employment Details</h2>
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <label class="form-label" for="employer_name">Employer Name <span class="text-danger">*</span></label>
                                <input id="employer_name" type="text" name="employer_name" value="<?php echo e(old('employer_name')); ?>" class="form-control" maxlength="30" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="job_title">Job Title <span class="text-danger">*</span></label>
                                <input id="job_title" type="text" name="job_title" value="<?php echo e(old('job_title')); ?>" class="form-control" maxlength="30" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="employee_number">Employee Number <span class="text-danger">*</span></label>
                                <input id="employee_number" type="text" name="employee_number" value="<?php echo e(old('employee_number')); ?>" class="form-control" maxlength="30" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="monthly_net_salary">Monthly Net Salary (K) <span class="text-danger">*</span></label>
                                <input id="monthly_net_salary" type="number" step="0.01" min="0" name="monthly_net_salary" value="<?php echo e(old('monthly_net_salary')); ?>" class="form-control" required>
                            </div>
                        </div>
                    </section>

                    <section class="application-section">
                        <h2 class="application-section-title">03. Loan Details</h2>
                        <div class="row g-3 mt-1">
                            <div class="col-md-8">
                                <label class="form-label" for="loanamount">Requested Advance Amount (K) <span class="text-danger">*</span></label>
                                <input id="loanamount" type="number" step="0.01" min="1" name="loanamount" value="<?php echo e(old('loanamount')); ?>" class="form-control" required>
                                <div class="form-text">30% interest rate per month. Loan duration is one month.</div>
                            </div>
                        </div>
                    </section>

                    <section class="application-section">
                        <h2 class="application-section-title">04. Supporting Documents &amp; Collateral</h2>
                        <div class="row g-3 mt-1">
                            <div class="col-12">
                                <label class="form-label" for="nrc">NRC Number <span class="text-danger">*</span></label>
                                <input id="nrc" type="text" name="nrc" value="<?php echo e(old('nrc')); ?>" class="form-control" maxlength="11" inputmode="numeric" pattern="[0-9]{6}/[0-9]{2}/[0-9]" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="nrc_document">NRC (front and back) <span class="text-danger">*</span></label>
                                <input id="nrc_document" type="file" name="nrc_document" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                                <div class="form-text">Upload a clear image or PDF, up to 5 MB.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="collateral_document">Collateral Document / Photo <span class="text-danger">*</span></label>
                                <input id="collateral_document" type="file" name="collateral_document" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                                <div class="form-text">Upload supporting proof of the collateral.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="collateral_description">Collateral Description <span class="text-danger">*</span></label>
                                <textarea id="collateral_description" name="collateral_description" rows="2" class="form-control" placeholder="e.g. Item and current market value" required><?php echo e(old('collateral_description')); ?></textarea>
                            </div>
                            <?php if($collateralFormDocument): ?>
                                <div class="col-12">
                                    <div class="alert alert-info mb-0">
                                        <strong>Collateral form:</strong>
                                        Download the form above, fill it in, then upload the completed copy below.
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="signed_form">Completed Collateral Form <span class="text-danger">*</span></label>
                                    <input id="signed_form" type="file" name="signed_form" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" required>
                                </div>
                            <?php endif; ?>
                            <div class="col-md-6">
                                <label class="form-label" for="recent_payslip">Recent Payslip <span class="text-danger">*</span></label>
                                <input id="recent_payslip" type="file" name="recent_payslip" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="proof_of_address">Proof of Residential Address <span class="text-danger">*</span></label>
                                <input id="proof_of_address" type="file" name="proof_of_address" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="bank_statement">Bank Statement <span class="text-danger">*</span></label>
                                <input id="bank_statement" type="file" name="bank_statement" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                            </div>
                        </div>
                    </section>

                    <section class="application-section">
                        <h2 class="application-section-title">05. Declaration</h2>
                        <div class="form-check mt-4">
                            <input id="declaration" type="checkbox" name="declaration" value="1" class="form-check-input" required>
                            <label for="declaration" class="form-check-label">
                                I confirm that the information provided is true and complete. I authorise employment and salary verification with my employer, credit checks, and salary deductions where applicable. I also acknowledge and agree to pay a K100 processing fee. <span class="text-danger">*</span>
                            </label>
                        </div>
                    </section>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-success btn-lg px-5">Submit Application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
(() => {
    const form = document.getElementById('loan-application-form');
    const fileInputs = Array.from(form.querySelectorAll('input[type="file"]'));
    const submitButton = form.querySelector('button[type="submit"]');
    const shouldRestoreFiles = <?php echo json_encode($errors->any(), 15, 512) ?>;
    const draftIdKey = 'loan-application-file-draft';
    const expiresAfter = 24 * 60 * 60 * 1000;
    const originalNoValidate = form.noValidate;
    let draftId = sessionStorage.getItem(draftIdKey);
    let database;
    let restorationPromise;

    if (!draftId) {
        draftId = window.crypto && window.crypto.randomUUID
            ? window.crypto.randomUUID()
            : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
        sessionStorage.setItem(draftIdKey, draftId);
    }

    function showNotice(message) {
        let notice = document.getElementById('file-recovery-notice');
        if (!notice) {
            notice = document.createElement('div');
            notice.id = 'file-recovery-notice';
            notice.className = 'alert alert-warning';
            notice.setAttribute('role', 'alert');
            form.parentNode.insertBefore(notice, form);
        }
        notice.textContent = message;
    }

    function openDatabase() {
        return new Promise((resolve, reject) => {
            const request = window.indexedDB.open('loan-application-drafts', 1);
            request.onupgradeneeded = () => request.result.createObjectStore('files', { keyPath: 'key' });
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }

    function getDraftFiles() {
        return new Promise((resolve, reject) => {
            const transaction = database.transaction('files', 'readonly');
            const request = transaction.objectStore('files').getAll();
            request.onsuccess = () => resolve(request.result.filter(file => file.key.startsWith(`${draftId}:`)));
            request.onerror = () => reject(request.error);
        });
    }

    function saveInput(input) {
        return new Promise((resolve, reject) => {
            const transaction = database.transaction('files', 'readwrite');
            const store = transaction.objectStore('files');
            const key = `${draftId}:${input.name}`;
            if (input.files.length) {
                const file = input.files[0];
                store.put({
                    key,
                    file,
                    name: file.name,
                    type: file.type,
                    lastModified: file.lastModified,
                    expiresAt: Date.now() + expiresAfter
                });
            } else {
                store.delete(key);
            }
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error);
        });
    }

    function clearDraftFiles() {
        return new Promise((resolve, reject) => {
            const transaction = database.transaction('files', 'readwrite');
            const store = transaction.objectStore('files');
            const request = store.getAll();
            request.onsuccess = () => request.result
                .filter(file => file.key.startsWith(`${draftId}:`) || file.expiresAt <= Date.now())
                .forEach(file => store.delete(file.key));
            request.onerror = () => reject(request.error);
            transaction.oncomplete = resolve;
            transaction.onerror = () => reject(transaction.error);
        });
    }

    if (!window.indexedDB || !window.DataTransfer) {
        showNotice('Your browser does not support recovering selected files. If submission fails, you may need to select them again.');
        return;
    }

    form.noValidate = true;
    submitButton.disabled = true;

    const databasePromise = openDatabase();
    fileInputs.forEach(input => {
        input.addEventListener('change', async () => {
            try {
                database = await databasePromise;
                await saveInput(input);
            } catch (error) {
                showNotice('Your browser could not save the selected files for recovery. If submission fails, you may need to select them again.');
            }
        });
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        await restorationPromise;
        if (!form.reportValidity()) {
            return;
        }
        try {
            database = await databasePromise;
            await Promise.all(fileInputs.map(saveInput));
        } catch (error) {
            showNotice('Your browser could not save the selected files for recovery. The form will still be submitted.');
        }
        form.noValidate = true;
        HTMLFormElement.prototype.submit.call(form);
    });

    restorationPromise = (async () => {
        try {
            database = await databasePromise;
            if (shouldRestoreFiles) {
                const savedFiles = await getDraftFiles();
                for (const savedFile of savedFiles) {
                    if (savedFile.expiresAt <= Date.now()) {
                        continue;
                    }
                    const input = fileInputs.find(fileInput => fileInput.name === savedFile.key.slice(draftId.length + 1));
                    if (input && !input.files.length) {
                        const transfer = new DataTransfer();
                        transfer.items.add(new File([savedFile.file], savedFile.name, {
                            type: savedFile.type,
                            lastModified: savedFile.lastModified
                        }));
                        input.files = transfer.files;
                    }
                }
            } else {
                await clearDraftFiles();
            }
        } catch (error) {
            showNotice('Your browser could not recover previously selected files. If submission fails, you may need to select them again.');
        } finally {
            form.noValidate = originalNoValidate;
            submitButton.disabled = false;
        }
    })();
})();
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const nrcInput = document.getElementById('nrc');

    if (!nrcInput) return;

    function formatNRC(value) {

        let digits = value.replace(/[^0-9]/g, '').substring(0, 9);

        if (digits.length > 8) {
            return digits.substring(0, 6) + '/' +
                   digits.substring(6, 8) + '/' +
                   digits.substring(8, 9);
        }

        if (digits.length > 6) {
            return digits.substring(0, 6) + '/' +
                   digits.substring(6);
        }

        return digits;
    }

    // Block letters and special characters when typing
    nrcInput.addEventListener('keypress', function (e) {
        if (!/[0-9]/.test(e.key)) {
            e.preventDefault();
        }
    });

    // Sanitize pasted text and all other input
    nrcInput.addEventListener('input', function () {
        this.value = formatNRC(this.value);
    });

    // Format existing values
    nrcInput.value = formatNRC(nrcInput.value);

});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/loan/apply.blade.php ENDPATH**/ ?>