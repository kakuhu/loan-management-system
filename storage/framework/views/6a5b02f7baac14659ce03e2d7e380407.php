<?php $__env->startSection('title', 'Application Details'); ?>

<?php $__env->startSection('content'); ?>
<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <p class="text-uppercase text-primary fw-bold mb-1">Application #<?php echo e($applicant->id); ?></p>
            <h2 class="mb-1"><?php echo e($applicant->name); ?></h2>
            <p class="text-muted mb-0"><?php echo e($applicant->loan_status); ?> · Submitted <?php echo e($applicant->reg_date); ?></p>
        </div>
        <a href="<?php echo e(url()->previous()); ?>" class="btn btn-outline-secondary">Back</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h4 class="mb-3">Personal and contact details</h4>
                    <dl class="row mb-0">
                        <?php $__currentLoopData = [
                            'name' => 'Full name',
                            'date_of_birth' => 'Date of birth',
                            'email' => 'Email',
                            'nrc' => 'NRC',
                            'contacts' => 'Phone number',
                            'cell_number' => 'Cell number',
                            'gps_coordinates' => 'GPS coordinates',
                            'location' => 'Location',
                            'marital_status' => 'Marital status',
                            'spouse_name' => 'Spouse name',
                        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(filled($applicant->{$field})): ?>
                                <dt class="col-sm-5"><?php echo e($label); ?></dt>
                                <dd class="col-sm-7"><?php echo e($applicant->{$field}); ?></dd>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h4 class="mb-3">Loan details</h4>
                    <dl class="row mb-0">
                        <?php $__currentLoopData = [
                            'loan_amount' => 'Principal amount',
                            'interest_rate' => 'Interest rate (%)',
                            'interest_amount' => 'Interest amount',
                            'loan_processing_fee' => 'Processing fee',
                            'total_amount_repayable' => 'Total repayable',
                            'loan_duration' => $applicant->source === 'web' ? 'Duration (months)' : 'Duration (weeks)',
                            'source' => 'Application source',
                            'admin_decision_at' => 'Final decision time',
                            'loan_status' => 'Status',
                            'credit_recommendation' => 'Credit recommendation',
                            'review_notes' => 'Review notes',
                        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(filled($applicant->{$field})): ?>
                                <dt class="col-sm-5"><?php echo e($label); ?></dt>
                                <dd class="col-sm-7">
                                    <?php if(in_array($field, ['loan_amount', 'interest_amount', 'loan_processing_fee', 'total_amount_repayable'], true)): ?>
                                        ZMW <?php echo e(number_format((float) $applicant->{$field}, 2)); ?>

                                    <?php else: ?>
                                        <?php echo e($applicant->{$field}); ?>

                                    <?php endif; ?>
                                </dd>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php if($applicant->created_by): ?>
                            <dt class="col-sm-5">Created by</dt>
                            <dd class="col-sm-7"><?php echo e($creator?->username ?? 'Account #'.$applicant->created_by); ?></dd>
                        <?php endif; ?>
                    </dl>
                    <?php if($applicant->declaration_accepted_at): ?>
                        <p class="small text-muted mb-0">Applicant declaration accepted <?php echo e($applicant->declaration_accepted_at->format('Y-m-d H:i:s')); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if(filled($applicant->business_type)
            || filled($applicant->business_experience_years)
            || filled($applicant->stock_of_item_sold)
            || filled($applicant->average_daily_sales)
            || filled($applicant->business_address)): ?>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h4 class="mb-3">Business and field details</h4>
                        <dl class="row mb-0">
                            <?php $__currentLoopData = [
                                'business_type' => 'Business type',
                                'business_experience_years' => 'Business experience (years)',
                                'stock_of_item_sold' => 'Stock of items sold',
                                'average_daily_sales' => 'Average daily sales',
                                'business_address' => 'Business address',
                            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if(filled($applicant->{$field})): ?>
                                    <dt class="col-sm-5"><?php echo e($label); ?></dt>
                                    <dd class="col-sm-7"><?php echo e($applicant->{$field}); ?></dd>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </dl>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if($applicant->public_application_details): ?>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h4 class="mb-3">Address, employment and next of kin</h4>
                        <dl class="row mb-0">
                            <?php $__currentLoopData = [
                                'residential_address' => 'Street address',
                                'residential_address_line_2' => 'Address line 2',
                                'city' => 'City',
                                'state' => 'State / Province',
                                'zip_code' => 'Zip code',
                                'country' => 'Country',
                                'next_of_kin_first_name' => 'Next of kin first name',
                                'next_of_kin_last_name' => 'Next of kin last name',
                                'next_of_kin_phone' => 'Next of kin phone',
                                'next_of_kin_relationship' => 'Next of kin relationship',
                                'employer_name' => 'Employer',
                                'job_title' => 'Job title',
                                'employee_number' => 'Employee number',
                                'monthly_net_salary' => 'Monthly net salary',
                                'collateral_description' => 'Collateral description',
                            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if(filled($applicant->public_application_details[$field] ?? null)): ?>
                                    <dt class="col-sm-5"><?php echo e($label); ?></dt>
                                    <dd class="col-sm-7"><?php echo e($applicant->public_application_details[$field]); ?></dd>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </dl>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h4 class="mb-3">Uploaded documents</h4>
                    <?php echo $__env->make('partials.applicant-documents', ['applicant' => $applicant], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/applications/show.blade.php ENDPATH**/ ?>