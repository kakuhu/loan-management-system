

<?php $__env->startSection('title', 'Create Client Application'); ?>

<?php $__env->startSection('content'); ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="card border-0 shadow-lg p-4 p-md-5" style="border-radius: 1.5rem; background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                    <div>
                        <p class="text-uppercase text-primary fw-bold mb-1" style="letter-spacing: 0.12em; font-size: 0.75rem;">Client onboarding</p>
                        <h2 class="mb-0 fw-bold">Loan Application Form</h2>
                    </div>
                    <a href="<?php echo e(session('staff_role') === 'field_agent' ? route('field.agent.dashboard') : route('loan.officer.dashboard')); ?>" class="btn btn-outline-secondary rounded-pill px-4">Back</a>
                </div>

                <?php if($errors->any()): ?>
                    <div class="alert alert-danger rounded-4">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e(session('staff_role') === 'field_agent' ? route('field.agent.applications.store') : route('loan.officer.applications.store')); ?>" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="source" value="<?php echo e(session('staff_role') === 'field_agent' ? 'field_agent' : 'loan_officer'); ?>">

                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Personal Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Client Full Name</label>
                                <input type="text" name="name" class="form-control form-control-lg rounded-4" maxlength="30" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Date of birth</label>
                                <input type="date" name="date_of_birth" class="form-control form-control-lg rounded-4" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" class="form-control form-control-lg rounded-4" maxlength="25" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">NRC</label>
                                <input id="nrc" type="text" name="nrc" class="form-control form-control-lg rounded-4" maxlength="11" inputmode="numeric" pattern="[0-9]{6}/[0-9]{2}/[0-9]" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Phone Number</label>
                                <input type="text" name="contacts" class="form-control form-control-lg rounded-4" maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Cell Number</label>
                                <input type="text" name="cell_number" class="form-control form-control-lg rounded-4" maxlength="10" minlength="10" pattern="[0-9]{10}" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">GPS coordinates &amp; location</label>
                                <input type="text" id="gps" name="gps_coordinates" class="form-control form-control-lg rounded-4" placeholder="e.g. -15.3875, 28.3228" maxlength="17" inputmode="decimal" aria-label="GPS coordinates">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Location</label>
                                <input type="text" name="location" class="form-control form-control-lg rounded-4" placeholder="Town/Area/Province" maxlength="20">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Marital status</label>
                                <select name="marital_status" class="form-select form-select-lg rounded-4">
                                    <option value="">Select status</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Spouse Name</label>
                                <input type="text" name="spouse_name" class="form-control form-control-lg rounded-4" maxlength="30">
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Business information</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Type of Business</label>
                                <input type="text" name="business_type" class="form-control form-control-lg rounded-4" maxlength="30">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Years of experience</label>
                                <input type="number" name="business_experience_years" class="form-control form-control-lg rounded-4" min="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Stock of item sold</label>
                                <input type="text" name="stock_of_item_sold" class="form-control form-control-lg rounded-4" maxlength="10">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Average daily sales</label>
                                <input type="number" step="0.01" name="average_daily_sales" class="form-control form-control-lg rounded-4">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Business Address</label>
                                <textarea name="business_address" rows="3" class="form-control rounded-4"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Loan Details</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Amount Applied For ZMW</label>
                                <input type="number" id="loanamount" name="loanamount" class="form-control form-control-lg rounded-4" min="500" max="10000" step="500" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Interest Rate</label>
                                <input type="text" id="interest_rate" class="form-control form-control-lg rounded-4" value="32%" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Interest Amount</label>
                                <input type="text" id="interest_amount" class="form-control form-control-lg rounded-4" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Processing Fee (2%, deducted from payout)</label>
                                <input type="text" id="loan_processing_fee" class="form-control form-control-lg rounded-4" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Total Amount Repayable</label>
                                <input type="text" id="total_amount_repayable" class="form-control form-control-lg rounded-4" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Amount to Disburse</label>
                                <input type="text" id="amount_to_disburse" class="form-control form-control-lg rounded-4" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Loan Tenure (Duration)</label>
                                <input type="text" class="form-control form-control-lg rounded-4" value="5 weeks" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Weekly Repayment (5 weeks)</label>
                                <input type="text" id="weekly_repayment" class="form-control form-control-lg rounded-4" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Daily Repayment (guide rounded)</label>
                                <input type="text" id="daily_repayment" class="form-control form-control-lg rounded-4" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Attachments</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Profile Pic</label>
                                <input type="file" name="image" class="form-control form-control-lg rounded-4" accept=".jpg,.jpeg,.png">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Collateral Document</label>
                                <input type="file" name="attachment" class="form-control form-control-lg rounded-4" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Signed form</label>
                                <input type="file" name="signed_form" class="form-control form-control-lg rounded-4" accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5">Submit to Credit Officer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const loanAmountInput = document.getElementById('loanamount');
    const calculatedFields = {
        interest_amount: document.getElementById('interest_amount'),
        loan_processing_fee: document.getElementById('loan_processing_fee'),
        total_amount_repayable: document.getElementById('total_amount_repayable'),
        amount_to_disburse: document.getElementById('amount_to_disburse'),
        weekly_repayment: document.getElementById('weekly_repayment'),
        daily_repayment: document.getElementById('daily_repayment'),
    };

    function formatAmount(amount) {
        return 'ZMW ' + amount.toFixed(2);
    }

    function updateLoanCalculations() {
        const amount = Number(loanAmountInput.value);
        if (!amount || amount < 500 || amount > 10000 || amount % 500 !== 0) {
            Object.values(calculatedFields).forEach(function (field) {
                field.value = '';
            });
            return;
        }

        const interest = Math.round(amount * 0.32 * 100) / 100;
        const fee = Math.round(amount * 0.02 * 100) / 100;
        const total = amount + interest;
        calculatedFields.interest_amount.value = formatAmount(interest);
        calculatedFields.loan_processing_fee.value = formatAmount(fee);
        calculatedFields.total_amount_repayable.value = formatAmount(total);
        calculatedFields.amount_to_disburse.value = formatAmount(amount - fee);
        calculatedFields.weekly_repayment.value = formatAmount(total / 5);
        calculatedFields.daily_repayment.value = 'ZMW ' + Math.round(total / 35);
    }

    loanAmountInput.addEventListener('input', updateLoanCalculations);
    updateLoanCalculations();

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

<script>
document.addEventListener('DOMContentLoaded', function () {

    const gpsInput = document.getElementById('gps');

    if (!gpsInput) return;

    gpsInput.addEventListener('input', function () {

        let value = this.value.replace(/[^0-9.,\- ]/g, '');

        // Keep only the first comma
        const parts = value.split(',');

        if (parts.length > 2) {
            value = parts[0] + ',' + parts.slice(1).join('');
        }

        this.value = value.substring(0, 24);
    });

});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/staff/create-application.blade.php ENDPATH**/ ?>