{{--
    Publish confirmation. The "notify parents" tick defaults ON for a first
    publish and OFF for a re-publish: exam dates get corrected often, and
    re-messaging every parent in the school over a room number change is how a
    school ends up turning notifications off entirely.

    Expects: $id, $exam, $classId (null = combined), $heading, $existing, $gaps.
--}}
@php $gaps = $gaps ?? []; @endphp
<div class="modal fade" id="{{ $id }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('school.datesheets.publish', $exam) }}" method="POST">
            @csrf
            <input type="hidden" name="class_id" value="{{ $classId }}">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ $heading }}</h5>
                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    @if($existing)
                        <div class="alert alert-warning py-2">
                            <i class="fas fa-history mr-1"></i>
                            Already published on {{ $existing->published_at?->format('d M, Y') }}.
                            Publishing again replaces it and marks the sheet
                            <strong>Revision {{ $existing->revision + 1 }}</strong>.
                        </div>
                    @endif

                    @if(!empty($gaps))
                        {{-- The half-empty-sheet guard. Confirming is a deliberate act,
                             so the list is spelled out rather than summarised as a count. --}}
                        <div class="alert alert-danger py-2">
                            <strong><i class="fas fa-puzzle-piece mr-1"></i> These have no paper on the sheet:</strong>
                            <ul class="mb-2 mt-1">
                                @foreach(array_slice($gaps, 0, 10) as $gap) <li>{{ $gap }}</li> @endforeach
                                @if(count($gaps) > 10) <li class="text-muted">…and {{ count($gaps) - 10 }} more</li> @endif
                            </ul>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="ack-{{ $id }}"
                                       name="acknowledge_gaps" value="1" required>
                                <label class="custom-control-label" for="ack-{{ $id }}">
                                    Publish anyway — these aren't being examined
                                </label>
                            </div>
                        </div>
                    @endif

                    <div class="form-group">
                        <label>Note for parents <span class="text-muted">(optional)</span></label>
                        <textarea name="notes" class="form-control" rows="2" maxlength="500"
                                  placeholder="e.g. Report 15 minutes before each paper. Bring your admit card.">{{ $existing->notes ?? '' }}</textarea>
                        <small class="form-text text-muted">Appears on the printed sheet and in the message.</small>
                    </div>

                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="notify-{{ $id }}" name="notify" value="1"
                               {{ $existing ? '' : 'checked' }}>
                        <label class="custom-control-label" for="notify-{{ $id }}">
                            Notify parents now
                        </label>
                    </div>
                    <small class="form-text text-muted">
                        Sends on whichever channels this school has enabled for <em>Exam Datesheet</em>
                        under Settings → Notifications. In-app notifications always go out.
                    </small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary">
                        <i class="fas fa-bullhorn mr-1"></i> {{ $existing ? 'Re-publish' : 'Publish' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
