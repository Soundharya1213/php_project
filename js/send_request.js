function sendServiceRequest(shopId){
    navigator.geolocation.getCurrentPosition(Pos => {
        fetch("send_request.php",{
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({
                shop_id: shopId,
                message: "My vechicle stopped suddenly",
                vehicle_info: "Honda Shine",
                issue_description: "Engine problem",
                latitude: Pos.coords.latitude,
                longitude: pos.coords.longitude
               })
        })
        .then(res => res.json())
        .then(data => {
            if(data.success){
                alert("Request sent successfully");
                location.reload();
            }else{
                alert(data.error);
            }       })
    })
}