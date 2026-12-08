<?php $__env->startSection('title', 'Password Recovery'); ?>

<?php $__env->startSection('content'); ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <h2 class="mb-4 text-center">Forgot your password?</h2>
                <p>Enter the email address linked to your account to request a password reset link.</p>

                <?php if(session('status')): ?>
                    <div class="alert alert-success"><?php echo e(session('status')); ?></div>
                <?php endif; ?>

                <?php if($errors->any()): ?>
                    <div class="alert alert-danger">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e(route('password.email')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label for="email" class="form-label">Account email</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?php echo e(old('email')); ?>" autocomplete="email" required>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Send reset link</button>
                </form>

                <div class="d-flex justify-content-center gap-3 mt-3 flex-wrap">
                    <a href="<?php echo e(route('admin.login')); ?>">Admin login</a>
                    <a href="<?php echo e(route('loan.officer.login')); ?>">Loan officer login</a>
                    <a href="<?php echo e(route('credit.officer.login')); ?>">Credit officer login</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/admin/passwords/email.blade.php ENDPATH**/ ?>