

<?php $__env->startSection('title', 'Approved Loans'); ?>

<?php $__env->startSection('content'); ?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Approved Loans</h2>
        <a href="<?php echo e(route('admin.dashboard')); ?>" class="btn btn-secondary">Back to dashboard</a>
    </div>

    <div class="card p-4">
        <form method="GET" action="<?php echo e(route('admin.approved_loans')); ?>" class="row g-2 align-items-end mb-3">
            <div class="col-md-9">
                <label class="form-label" for="approved-loan-search">Search by name, contact, or NRC</label>
                <input id="approved-loan-search" type="search" name="search" value="<?php echo e($search); ?>" class="form-control" maxlength="255" placeholder="Name, phone number, or NRC">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                <?php if($search !== ''): ?>
                    <a href="<?php echo e(route('admin.approved_loans')); ?>" class="btn btn-outline-secondary">Clear</a>
                <?php endif; ?>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Loan Amount</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $applicants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $applicant): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><a href="<?php echo e(route('application.details', $applicant)); ?>"><?php echo e($applicant->name); ?></a></td>
                            <td><?php echo e($applicant->email); ?></td>
                            <td>K<?php echo e(number_format($applicant->loan_amount, 2)); ?></td>
                            <td><?php echo e($applicant->loan_duration); ?></td>
                            <td><?php echo e($applicant->loan_status); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="5"><?php echo e($search !== '' ? 'No approved loans matched your search.' : 'No approved loans found.'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($applicants->hasPages()): ?>
            <div class="d-flex justify-content-center mt-4">
                <?php echo e($applicants->links()); ?>

            </div>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/admin/approved-loans.blade.php ENDPATH**/ ?>