<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Application Update</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1f2937; background: #f3f4f6; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 32px;">
        <h2 style="margin-top: 0; color: #991b1b;">Loan application update</h2>

        <p>Dear <?php echo e($applicant->name); ?>,</p>
        <p>After reviewing your application, we are unable to approve your loan at this time.</p>
        <p><strong>Reason:</strong> <?php echo e($applicant->review_notes); ?></p>

        <p style="margin-bottom: 0;">Best regards,<br>
        Loan Support Team</p>
    </div>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\laravel-app\resources\views/emails/loan-rejected.blade.php ENDPATH**/ ?>