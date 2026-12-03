<?php
session_start();
$registrationFlash = $_SESSION['registrationFlash'] ?? null;
unset($_SESSION['registrationFlash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration | PabTech</title>
    <link rel="stylesheet" href="formRegistration.css">
</head>
<body>
    <main class="registration-page">
        <section class="registration-card" aria-labelledby="page-title">
            <nav class="page-nav" aria-label="Page navigation">
                <a href="../landingPage.html">Home</a>
                <a href="../../dashboard/">Dashboard</a>
            </nav>
            <header class="page-header">
                <p class="eyebrow">PabTech Student Portal</p>
                <h1 id="page-title">Student Registration</h1>
                <p>Enter your details below to complete your student profile.</p>
            </header>

            <?php if (
                is_array($registrationFlash)
                && is_string($registrationFlash['title'] ?? null)
                && is_string($registrationFlash['message'] ?? null)
            ): ?>
                <?php
                $isSuccess = ($registrationFlash['type'] ?? '') === 'success';
                $flashRole = $isSuccess ? 'status' : 'alert';
                ?>
                <div class="form-message <?= $isSuccess ? 'success' : 'error' ?>" role="<?= $flashRole ?>">
                    <strong><?= htmlspecialchars($registrationFlash['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p><?= nl2br(htmlspecialchars($registrationFlash['message'], ENT_QUOTES, 'UTF-8')) ?></p>
                </div>
            <?php endif; ?>

            <form action="../../backend/register.php" method="post" enctype="multipart/form-data">
                <fieldset>
                    <legend>Personal information</legend>

                    <div class="field profile-field">
                        <label for="profile-image">Profile image</label>
                        <input id="profile-image" name="profileImage" type="file" accept="image/*" required>
                        <small>Choose an image file for your student profile.</small>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="first-name">First name</label>
                            <input id="first-name" name="firstName" type="text" autocomplete="given-name" required>
                        </div>
                        <div class="field">
                            <label for="middle-name">Middle name</label>
                            <input id="middle-name" name="middleName" type="text" autocomplete="additional-name">
                        </div>
                        <div class="field">
                            <label for="last-name">Last name</label>
                            <input id="last-name" name="lastName" type="text" autocomplete="family-name" required>
                        </div>
                        <div class="field">
                            <label for="email">Email address</label>
                            <input id="email" name="email" type="email" autocomplete="email" required>
                        </div>
                        <div class="field">
                            <label for="phone-number">Phone number</label>
                            <input id="phone-number" name="phoneNumber" type="tel" autocomplete="tel" required>
                        </div>
                        <div class="field">
                            <label for="date-of-birth">Date of birth</label>
                            <input id="date-of-birth" name="dateOfBirth" type="date" autocomplete="bday" required>
                        </div>
                        <div class="field">
                            <label for="gender">Gender</label>
                            <select id="gender" name="gender" required>
                                <option value="" selected disabled>Select gender</option>
                                <option value="female">Female</option>
                                <option value="male">Male</option>
                                <option value="another">Another</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="state">State</label>
                            <select id="state" name="state" autocomplete="address-level1" required>
                                <option value="" selected disabled>Select state</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="local-government">Local government</label>
                            <select id="local-government" name="localGovernment" autocomplete="address-level2" required disabled>
                                <option value="" selected disabled>Select a state first</option>
                            </select>
                        </div>
                        <div class="field field-full">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" rows="3" autocomplete="street-address" required></textarea>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Admission requirements</legend>
                    <div class="form-grid">
                        <div class="field">
                            <label for="next-of-kin">Next of kin</label>
                            <input id="next-of-kin" name="nextOfKin" type="text" required>
                        </div>
                        <div class="field">
                            <label for="jamb-score">JAMB score</label>
                            <input id="jamb-score" name="jambScore" type="number" min="0" max="400" step="1" required>
                        </div>
                    </div>
                </fieldset>

                <button class="submit-button" type="submit">Submit registration</button>
            </form>
        </section>
    </main>

    <script>
        const stateSelect = document.getElementById('state');
        const localGovernmentSelect = document.getElementById('local-government');
        let statesData;

        fetch('states-localgovts.json')
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`Could not load state data (${response.status}).`);
                }
                return response.json();
            })
            .then((data) => {
                statesData = data;
                data.states.forEach(({ state }) => {
                    const option = document.createElement('option');
                    option.value = state;
                    option.textContent = state;
                    stateSelect.append(option);
                });
            })
            .catch((error) => {
                stateSelect.options[0].textContent = 'State list unavailable';
                stateSelect.disabled = true;
                console.error(error);
            });

        stateSelect.addEventListener('change', () => {
            localGovernmentSelect.replaceChildren();
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Select local government';
            placeholder.disabled = true;
            placeholder.selected = true;
            localGovernmentSelect.append(placeholder);

            const selectedState = statesData.states.find(({ state }) => state === stateSelect.value);
            if (!selectedState) {
                throw new Error('No local governments found for the selected state.');
            }
            selectedState.local.forEach((localGovernment) => {
                const option = document.createElement('option');
                option.value = localGovernment;
                option.textContent = localGovernment;
                localGovernmentSelect.append(option);
            });
            localGovernmentSelect.disabled = false;
        });
    </script>
</body>
</html>