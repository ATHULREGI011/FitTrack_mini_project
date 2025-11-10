<form method="POST" action="payment_gateway.php">
    <div class="mb-3">
        <label for="coach_id" class="form-label">Select Coach</label>
        <select name="coach_id" id="coach_id" class="form-select" required>
            <option value="">-- Choose a Coach --</option>
            <?php
            mysqli_data_seek($coaches, 0); // Reset pointer
            while ($coach = mysqli_fetch_assoc($coaches)):
            ?>
                <option value="<?= $coach['id'] ?>"><?= htmlspecialchars($coach['name']) ?></option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="mb-3">
        <label for="duration" class="form-label">Select Plan Duration</label>
        <select name="duration" id="duration" class="form-select" required>
            <option value="1">1 Month</option>
            <option value="2">2 Months</option>
            <option value="3">3 Months</option>
        </select>
    </div>

    <button type="submit" class="btn btn-success">💳 Proceed to Payment</button>
</form>
