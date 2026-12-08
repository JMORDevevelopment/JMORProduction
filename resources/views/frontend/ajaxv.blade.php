<div class="ts-work-card" id="accordion{{ $id }}">
    <div class="ts-work-card__head">
        <span class="ts-work-card__title"><i class="fa fa-television" aria-hidden="true"></i> Entry {{ $id }}</span>
        <button type="button" class="ts-work-card__remove" onclick="remove_parent(this);"
                aria-label="Remove entry {{ $id }}">
            <i class="fa fa-trash" aria-hidden="true"></i> Remove
        </button>
    </div>
    <div class="ts-work-card__grid">
        <div class="ts-work-card__field ts-work-card__field--wide">
            <label for="work_name{{ $id }}">Show or Experience <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="work_name[]" id="work_name{{ $id }}" class="form-control"
                   value="{{ $work_name }}" maxlength="255" required>
        </div>
        <div class="ts-work-card__field">
            <label for="work_from{{ $id }}">From <span class="text-danger" aria-hidden="true">*</span></label>
            <div class="ts-date" data-ts-date data-value="{{ $work_from }}">
                <select class="form-select ts-date__month" data-ts-date-month
                        aria-label="Experience start month" required>
                    <option value="">Month</option>
                </select>
                <select class="form-select ts-date__year" data-ts-date-year
                        aria-label="Experience start year" required>
                    <option value="">Year</option>
                </select>
                <input type="hidden" name="work_from[]" id="work_from{{ $id }}" value="{{ $work_from }}" required>
            </div>
        </div>
        <div class="ts-work-card__field">
            <label for="work_to{{ $id }}">To <span class="text-danger" aria-hidden="true">*</span></label>
            <div class="ts-date" data-ts-date data-value="{{ $work_to }}">
                <select class="form-select ts-date__month" data-ts-date-month
                        aria-label="Experience end month" required>
                    <option value="">Month</option>
                </select>
                <select class="form-select ts-date__year" data-ts-date-year
                        aria-label="Experience end year" required>
                    <option value="">Year</option>
                </select>
                <input type="hidden" name="work_to[]" id="work_to{{ $id }}" value="{{ $work_to }}" required>
            </div>
        </div>
        <div class="ts-work-card__field ts-work-card__field--wide">
            <label for="detail{{ $id }}">Description <span class="ts-work-optional">optional</span></label>
            <textarea name="work_detail[]" id="detail{{ $id }}" class="form-control" rows="2"
                      maxlength="500">{{ $work_detail }}</textarea>
        </div>
        <div class="ts-work-card__field ts-work-card__field--wide">
            <label for="web{{ $id }}">Web Link <span class="ts-work-optional">optional</span></label>
            <input type="url" name="weblink[]" id="web{{ $id }}" class="form-control"
                   value="{{ $work_web }}" placeholder="https://">
        </div>
    </div>
</div>
