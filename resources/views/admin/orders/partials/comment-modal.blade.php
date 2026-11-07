<div class="modal fade" id="commentModal" tabindex="-1" aria-labelledby="commentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h3" id="commentModalTitle">Comments <span class="text-secondary fw-normal" data-comment-title></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form class="mb-3">
                    <label class="form-label" for="comment-body">Add a note as {{ auth()->user()->name }}</label>
                    <textarea id="comment-body" class="form-control mb-2" rows="2" maxlength="1000" placeholder="Called at 11am, no answer. Try again after 4pm." required></textarea>
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="text-danger small" data-comment-error role="alert"></div>
                        <button type="submit" class="btn btn-primary">Save note</button>
                    </div>
                </form>
                <div data-comment-list aria-live="polite"></div>
            </div>
        </div>
    </div>
</div>
