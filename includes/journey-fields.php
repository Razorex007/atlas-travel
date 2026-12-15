<div class="form-group">
    <label for="caption">Caption</label>
    <textarea
        id="caption"
        name="caption"
        maxlength="500"
        rows="4"
        placeholder="Tell us about this moment..."
        required
    >
        <?= atlas_escape($values['caption']) ?>
    </textarea>
    <small><span id="caption-count">0</span>/500 characters</small>
</div>

<div class="form-group">
    <label for="location">Location</label>
    <input
        type="text"
        id="location"
        name="location"
        maxlength="150"
        value="<?= atlas_escape($values['location']) ?>"
        placeholder="For example: Yosemite, California"
        required
    >
</div>

<div class="form-row">
    <div class="form-group">
        <label for="category">Category</label>
        <select
            id="category"
            name="category"
            required
        >
            <option value="">Choose a category</option>
            <?php foreach (atlas_categories() as $category): ?>
                <option
                    value="<?= atlas_escape($category) ?>"
                    <?= $values['category'] === $category ? 'selected' : '' ?>
                >
                    <?= atlas_escape($category) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="travel-date">Travel date</label>
        <input
            type="date"
            id="travel-date"
            name="travel_date"
            max="<?= date('Y-m-d') ?>"
            value="<?= atlas_escape($values['travel_date']) ?>"
        >
    </div>
</div>

<div class="form-group">
    <label for="travel-tip">Travel tip</label>
    <textarea
        id="travel-tip"
        name="travel_tip"
        maxlength="500"
        rows="3"
        placeholder="Share something future visitors should know..."
    >
        <?= atlas_escape($values['travel_tip']) ?>
    </textarea>
    <small><span id="tip-count">0</span>/500 characters</small>
</div>
