async function generateSI() {
    const customer = document.getElementById('customer').value;
    const tender = document.getElementById('tender').value;
    const csrf = document.getElementById('csrf').value;

    // We bundle the products as discussed
    const items = [
        { name: "Subscription Registration Fee", price: 2000.00 },
        { name: "Monthly Subscription Fee (M1)", price: 500.00 }
    ];

    const formData = new FormData();
    formData.append('customer', customer);
    formData.append('tender', tender);
    formData.append('total_amount', 2500.00);
    formData.append('items', JSON.stringify(items));
    formData.append('csrf_token', csrf);

    const response = await fetch('../API/generate_si.php', {
        method: 'POST',
        body: formData
    });

    const result = await response.json();

    if(result.status === 'success') {
        alert("Success! Sales Invoice " + result.si_number + " generated.");
        location.reload(); // To refresh table
    } else {
        alert("Error: " + result.message);
    }
}