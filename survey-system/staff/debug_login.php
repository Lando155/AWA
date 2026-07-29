<?php
/**
 * staff/debug_login.php
 * TEMPORARY DIAGNOSTIC TOOL — delete after use.
 *
 * Lets staff enter an account number + the password the member is typing,
 * and shows exactly why password_verify() is failing (if it is).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_staff_login();

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_number = trim($_POST['account_number'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM members WHERE account_number = ?");
    $stmt->execute([$account_number]);
    $member = $stmt->fetch();

    $result = [
        'input_account_number' => $account_number,
        'input_password' => $password,
        'input_password_length' => strlen($password),
        'member_found' => (bool)$member,
    ];

    if ($member) {
        $storedHash = $member['password'];
        $result['status'] = $member['status'];
        $result['is_first_login'] = $member['is_first_login'];
        $result['stored_account_number'] = $member['account_number'];
        $result['stored_account_number_matches_exactly'] = ($member['account_number'] === $account_number);
        $result['stored_hash_raw'] = $storedHash;
        $result['stored_hash_length'] = strlen($storedHash);
        $result['stored_hash_looks_valid'] = (bool)preg_match('/^\$(2y|2a|2b|argon2i|argon2id)\$/', $storedHash);
        $result['stored_hash_has_leading_or_trailing_whitespace'] = ($storedHash !== trim($storedHash));

        // Try several variants to pinpoint the mismatch
        $result['verify_exact_input'] = password_verify($password, $storedHash);
        $result['verify_trimmed_input'] = password_verify(trim($password), $storedHash);
        $result['verify_against_account_number'] = password_verify($member['account_number'], $storedHash);
        $result['verify_against_trimmed_stored_hash'] = password_verify($password, trim($storedHash));
    }
}

require_once __DIR__ . '/../includes/header_staff.php';
?>

<h1>Login Debug Tool</h1>
<p class="alert alert-error">Temporary tool. Delete this file when done — it exposes password hashes.</p>

<div class="card" style="max-width:600px;">
    <form method="POST" action="debug_login.php">
        <label for="account_number">Account Number (as the member types it)</label>
        <input type="text" id="account_number" name="account_number" required
               value="<?= clean($_POST['account_number'] ?? '') ?>">

        <label for="password">Password (as the member types it)</label>
        <input type="text" id="password" name="password" required
               value="<?= clean($_POST['password'] ?? '') ?>">

        <button type="submit" class="btn">Test Login</button>
    </form>
</div>

<?php if ($result): ?>
    <div class="card">
        <h2 style="margin-top:0;">Result</h2>
        <table>
            <tbody>
            <?php foreach ($result as $key => $value): ?>
                <tr>
                    <td><strong><?= clean($key) ?></strong></td>
                    <td>
                        <?php if (is_bool($value)): ?>
                            <?= $value ? '✅ true' : '❌ false' ?>
                        <?php else: ?>
                            <code><?= clean((string)$value) ?></code>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (isset($result['member_found']) && !$result['member_found']): ?>
            <div class="alert alert-error">
                No member row matched that exact account_number string. Check for typos, extra spaces,
                or a different format (e.g. "COOP-0001" vs "COOP0001") between what's stored and what's typed.
            </div>
        <?php elseif (isset($result['verify_exact_input']) && !$result['verify_exact_input']):
            if ($result['verify_trimmed_input']): ?>
                <div class="alert alert-error">
                    The password matches once trimmed — the member (or the form) is sending extra
                    whitespace. Consider trimming <code>$_POST['password']</code> in login.php,
                    or check for autofill/autocomplete adding spaces.
                </div>
            <?php elseif ($result['verify_against_account_number']): ?>
                <div class="alert alert-error">
                    The stored hash actually matches the ACCOUNT NUMBER, not the password just tested.
                    The member is typing the wrong password — they should be using their account number
                    as the default password (unless it was already reset to something else).
                </div>
            <?php elseif (!$result['stored_hash_looks_valid']): ?>
                <div class="alert alert-error">
                    The stored value doesn't look like a valid bcrypt/argon hash at all — it may have
                    been corrupted or escaped incorrectly on insert (e.g. literal backslashes before
                    each "$"). Re-run the password reset for this member from members.php.
                </div>
            <?php else: ?>
                <div class="alert alert-error">
                    None of the variants matched. The stored hash simply isn't a hash of this password
                    or the account number. Use "Reset Password" on members.php to set a known password
                    for this member and have them try again.
                </div>
            <?php endif; ?>
        <?php elseif (isset($result['verify_exact_input']) && $result['verify_exact_input']): ?>
            <div class="alert alert-success">
                This password verifies correctly against the stored hash. If the member still can't log
                in, the issue may be a copy-paste error on their end, or something client-side (check
                validation.js isn't blocking submission).
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>