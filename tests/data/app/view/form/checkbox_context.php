<!doctype html>
<html>
    <head><title></title></head>
    <body>
        <form>
            <input type="checkbox" id="first" name="first">
            <label for="first">Remember me</label>
            <input type="radio" id="outer-yes" name="outer" value="yes">

            <div class="nested">
                <input type="checkbox" id="second" name="second">
                <label for="second">Remember me</label>
                <input type="radio" id="inner-yes" name="inner" value="yes">
            </div>
        </form>
    </body>
</html>
