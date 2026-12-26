<script>
	// A double click must not buy twice
	$(".purchase").submit(function(event)
	{
		if($(this).data("sent")) event.preventDefault();
		$(this).data("sent", true);
	});
	// The page can come back from the memory of the browser
	$(window).on("pageshow", function() { $(".purchase").removeData("sent"); });
</script>
