
<?php
$response = "";

if(isset($_POST['message']))
{
    $message = strtolower(trim($_POST['message']));

    if(strpos($message,'interview') !== false)
    {
        $response = "👔 Interview Outfit:<br>
        • White Formal Shirt<br>
        • Black Trouser<br>
        • Formal Shoes<br>
        • Optional Blazer";
    }

    elseif(
        strpos($message,'college') !== false ||
        strpos($message,'collage') !== false ||
        strpos($message,'class') !== false ||
        strpos($message,'campus') !== false
    )
    {
        $response = "🎓 College Outfit:<br>
        • Blue Jeans<br>
        • Casual Shirt/T-Shirt<br>
        • Sneakers<br>
        • Comfortable Backpack";
    }

    elseif(strpos($message,'party') !== false)
    {
        $response = "🎉 Party Outfit:<br>
        • Stylish Shirt/Top<br>
        • Black Jeans<br>
        • Sneakers or Boots<br>
        • Watch & Accessories";
    }

    elseif(
        strpos($message,'ethnic') !== false ||
        strpos($message,'traditional') !== false
    )
    {
        $response = "🪔 Ethnic Outfit:<br>
        • Kurta & Pajama<br>
        • Saree/Traditional Dress<br>
        • Ethnic Footwear";
    }

    elseif(
        strpos($message,'office') !== false ||
        strpos($message,'work') !== false
    )
    {
        $response = "💼 Office Outfit:<br>
        • Formal Shirt<br>
        • Grey/Black Trouser<br>
        • Formal Shoes";
    }

    elseif(
        strpos($message,'usual') !== false ||
        strpos($message,'casual') !== false
    )
    {
        $response = "👕 Casual Outfit:<br>
        • T-Shirt<br>
        • Jeans<br>
        • Sports Shoes";
    }

    elseif(strpos($message,'rain') !== false)
    {
        $response = "🌧️ Rainy Day Outfit:<br>
        • Dark Clothes<br>
        • Waterproof Shoes<br>
        • Light Jacket";
    }

    elseif(strpos($message,'tomorrow') !== false)
    {
        $response = "📅 Check your calendar for tomorrow's scheduled outfit.";
    }

    else
    {
        $response = "🤖 Ask me about:
        Interview, College, Party, Office, Casual, Ethnic, Rainy Day outfits.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>CampusFit Fashion Assistant</title>

    <style>
        body{
            font-family: Arial, sans-serif;
            background:#f5f5f5;
        }

        .container{
            width:600px;
            margin:50px auto;
            background:white;
            padding:20px;
            border-radius:10px;
            box-shadow:0 0 10px rgba(0,0,0,0.2);
        }

        h2{
            text-align:center;
            color:#333;
        }

        .chat{
            margin-top:20px;
        }

        .user{
            background:#d1ecf1;
            padding:10px;
            border-radius:8px;
            margin-bottom:10px;
        }

        .bot{
            background:#d4edda;
            padding:10px;
            border-radius:8px;
        }

        input[type=text]{
            width:65%;
            padding:10px;
        }

        button{
            padding:10px 15px;
            cursor:pointer;
        }

        .back-btn{
            display:inline-block;
            text-decoration:none;
            background:#007bff;
            color:white;
            padding:10px 15px;
            border-radius:5px;
            margin-bottom:10px;
        }

        .back-btn:hover{
            background:#0056b3;
        }
    </style>
</head>
<body>

<div class="container">

    <h2>👕 CampusFit Fashion Assistant</h2>

    <a href="dashboard.php" class="back-btn">
        ⬅ Back to Dashboard
    </a>

    <br><br>

    <form method="POST">

        <input type="text"
               id="message"
               name="message"
               placeholder="Ask about outfits..."
               required>

        <button type="button" onclick="startVoice()">🎤</button>

        <button type="submit">Send</button>

    </form>

    <?php if(isset($_POST['message'])) { ?>

        <div class="chat">

            <div class="user">
                <strong>You:</strong>
                <?php echo htmlspecialchars($_POST['message']); ?>
            </div>

            <div class="bot">
                <strong>Assistant:</strong><br>
                <?php echo $response; ?>
            </div>

        </div>

    <?php } ?>

</div>

<script>
function startVoice()
{
    if (!('webkitSpeechRecognition' in window) &&
        !('SpeechRecognition' in window))
    {
        alert("Speech Recognition is not supported in this browser.");
        return;
    }

    const SpeechRecognition =
        window.SpeechRecognition ||
        window.webkitSpeechRecognition;

    const recognition = new SpeechRecognition();

    recognition.lang = 'en-US';
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;

    recognition.start();

    recognition.onstart = function()
    {
        console.log("Voice recognition started");
    };

    recognition.onresult = function(event)
    {
        document.getElementById("message").value =
            event.results[0][0].transcript;
    };

    recognition.onerror = function(event)
    {
        alert("Microphone Error: " + event.error);
    };
}
</script>

</body>
</html>
```
