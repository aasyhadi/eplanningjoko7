<div class="form-group">
    <label class="form-label">{!! $label !!} @if($required) <star>*</star> @endif</label>
	<div class="col-{{$md_size}} mb-3">
		<input type="text" name="{{$name}}" id="{{$name}}" placeholder="yyyy-mm-dd" value="{{$default}}" @if($required) required="required" @endif class="form-control datemask datepicker">
	</div>
</div>
