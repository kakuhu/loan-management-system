<?php $__env->startSection('title', 'Admin Verification'); ?>

<?php $__env->startSection('content'); ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <h2 class="mb-3 text-center">Verify Admin Sign-In</h2>
                <p class="text-muted text-center">Enter the email code, a 6-digit authenticator code, or one of your recovery codes.</p>

                <?php if(session('status')): ?>
                    <div class="alert <?php echo e(session('pending_admin_email_status') === 'queued' ? 'alert-info' : 'alert-warning'); ?>">
                        <?php echo e(session('status')); ?>

                    </div>
                <?php endif; ?>

                <?php if($errors->any()): ?>
                    <div class="alert alert-danger">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo e(route('admin.mfa.verify')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label for="code" class="form-label">Verification or recovery code</label>
                        <input
                            type="text"
                            name="code"
                            id="code"
                            class="form-control"
                            autocomplete="one-time-code"
                            maxlength="64"
                            required
                            autofocus
                        >
                        <div class="form-text">Each recovery code can be used once. Keep unused codes private.</div>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Verify and sign in</button>
                </form>

                <form method="POST" action="<?php echo e(route('admin.mfa.resend')); ?>" class="mt-3">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn btn-outline-secondary w-100">Send a new code</button>
                </form>

                <a class="text-center mt-3" href="<?php echo e(route('admin.login')); ?>">Return to admin login</a>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/admin/mfa.blade.php ENDPATH**/ ?>