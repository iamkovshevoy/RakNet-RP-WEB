<script>
	$("[data-digit]").click(function() { $("#code").val(($("#code").val() + $(this).data("digit")).substring(0, 10)); });
	$("#erase").click(function() { $("#code").val($("#code").val().slice(0, -1)); });
</script>
