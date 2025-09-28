document.addEventListener("DOMContentLoaded", () => {
    const calendar = document.getElementById("calendar");
    const monthLabel = document.getElementById("monthLabel");
    const dateInput = document.getElementById("dateInput");
    const slotInfo = document.getElementById("slotInfo");
    const bookBtn = document.getElementById("bookDateBtn");
    const orderSection = document.getElementById("orderSection");
    const bookedDateP = document.getElementById("bookedDate"); // ✅ reference to <p>


    let today = new Date();
    today.setHours(0, 0, 0, 0); // normalize
    let currentMonth = today.getMonth();
    let currentYear = today.getFullYear();
    let bookedSlots = {};
    let selectedDate = null;

    // Fetch booked slots from server
    fetch("get_slots.php")
        .then(res => res.json())
        .then(data => {
            bookedSlots = data;
            renderCalendar(currentYear, currentMonth);
        });

    function renderCalendar(year, month) {
        calendar.innerHTML = "";
        monthLabel.textContent = `${year}-${String(month + 1).padStart(2, "0")}`;

        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        // Empty cells for alignment
        for (let i = 0; i < firstDay; i++) {
            const emptyCell = document.createElement("div");
            calendar.appendChild(emptyCell);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const dateStr = `${year}-${String(month + 1).padStart(2, "0")}-${String(day).padStart(2, "0")}`;
            const slotsLeft = 50 - (bookedSlots[dateStr] || 0);

            const thisDate = new Date(year, month, day);
            const cell = document.createElement("div");
            cell.classList.add("calendar-cell");

            const btn = document.createElement("button");
            btn.type = "button";
            btn.textContent = day;

            if (thisDate < today) {
                btn.disabled = true;
                btn.classList.add("past");
            } else if (slotsLeft <= 0) {
                btn.disabled = true;
                btn.classList.add("full");
            } else {
                btn.addEventListener("click", () => {
                    const prev = document.querySelector("#calendar button.selected");
                    if (prev) prev.classList.remove("selected");

                    btn.classList.add("selected");
                    selectedDate = dateStr;
                    slotInfo.textContent = `Selected: ${dateStr} → ${slotsLeft} slots left`;
                });
            }

            cell.appendChild(btn);

            const slotLabel = document.createElement("small");
            slotLabel.classList.add("slot-label");
            slotLabel.textContent = `${slotsLeft} left`;
            cell.appendChild(slotLabel);

            calendar.appendChild(cell);
        }
    }

    // Month navigation
    document.getElementById("prevMonth").addEventListener("click", () => {
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        renderCalendar(currentYear, currentMonth);
    });

    document.getElementById("nextMonth").addEventListener("click", () => {
        currentMonth++;
        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }
        renderCalendar(currentYear, currentMonth);
    });



    // Book date button
    bookBtn.addEventListener("click", () => {
        if (!selectedDate) {
            alert("Please select a date first!");
            return;
        }

        dateInput.value = selectedDate;
        bookedDateP.textContent = "Booked Date: " + selectedDate;
        bookedDateP.style.display = "block";

        // disable button & show order form
        bookBtn.disabled = true;
        orderSection.style.display = "block";
        
    });
});
