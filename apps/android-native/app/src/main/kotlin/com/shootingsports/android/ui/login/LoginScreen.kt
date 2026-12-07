package com.shootingsports.android.ui.login

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Visibility
import androidx.compose.material.icons.outlined.VisibilityOff
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.shootingsports.android.ui.components.ErrorRow
import com.shootingsports.android.ui.components.Eyebrow
import com.shootingsports.android.ui.components.HeroBand
import com.shootingsports.android.ui.components.LinkText
import com.shootingsports.android.ui.components.PrimaryButton
import com.shootingsports.android.ui.theme.ErrorRed
import com.shootingsports.android.ui.util.openUrl

/**
 * M1 — Sign in.
 *
 * Covers the spec states:
 *   M1a Resting            — button enabled once both fields are non-empty
 *   M1b Submitting         — fields disabled, "Signing in" button label
 *   M1c Invalid credentials — ErrorRow above the fields, password cleared
 *   M1d Offline / network   — ErrorRow, both fields untouched
 *
 * Copy is spec-mandated: "Signed-in shooters save matches, follow
 * sports, and manage their clubs or business."
 */
private const val PASSWORD_RESET_URL = "https://shootingsports.co.za/password/reset"
private const val REGISTER_URL = "https://shootingsports.co.za/register"

@Composable
fun LoginScreen(
    onSignedIn: () -> Unit,
    vm: LoginViewModel = viewModel(factory = LoginViewModel.FACTORY)
) {
    val state by vm.state.collectAsStateWithLifecycle()
    val context = LocalContext.current
    val kb = LocalSoftwareKeyboardController.current
    val scroll = rememberScrollState()

    Column(
        modifier = Modifier
            .fillMaxSize()
            .imePadding()
            .verticalScroll(scroll)
    ) {
        HeroBand(eyebrow = "Welcome", title = "Sign in")

        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(20.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp)
        ) {
            Text(
                "Signed-in shooters save matches, follow sports, and manage their clubs or business.",
                style = MaterialTheme.typography.bodyLarge,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            if (state.errorKind != null) {
                ErrorRow(
                    message = errorCopy(state.errorKind, state.errorMessage)
                )
            }

            Column {
                Eyebrow("Email")
                Spacer(Modifier.height(6.dp))
                OutlinedTextField(
                    value = state.email,
                    onValueChange = vm::setEmail,
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true,
                    enabled = !state.submitting,
                    placeholder = { Text("you@example.com") },
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Email,
                        imeAction = ImeAction.Next
                    ),
                    shape = MaterialTheme.shapes.small
                )
            }

            Column {
                Eyebrow("Password")
                Spacer(Modifier.height(6.dp))
                val passwordError = state.errorKind == LoginErrorKind.INVALID
                OutlinedTextField(
                    value = state.password,
                    onValueChange = vm::setPassword,
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true,
                    enabled = !state.submitting,
                    isError = passwordError,
                    visualTransformation = if (state.showPassword) VisualTransformation.None
                    else PasswordVisualTransformation(),
                    placeholder = { Text("Your password") },
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Password,
                        imeAction = ImeAction.Go
                    ),
                    keyboardActions = KeyboardActions(
                        onGo = {
                            kb?.hide()
                            vm.submit(onSignedIn)
                        }
                    ),
                    trailingIcon = {
                        IconButton(onClick = vm::toggleShowPassword) {
                            Icon(
                                if (state.showPassword) Icons.Outlined.VisibilityOff
                                else Icons.Outlined.Visibility,
                                contentDescription =
                                    if (state.showPassword) "Hide password" else "Show password",
                                tint = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    },
                    colors = OutlinedTextFieldDefaults.colors(
                        errorBorderColor = ErrorRed
                    ),
                    shape = MaterialTheme.shapes.small
                )
            }

            PrimaryButton(
                label = if (state.submitting) "Signing in" else "Sign in",
                onClick = {
                    kb?.hide()
                    vm.submit(onSignedIn)
                },
                enabled = state.canSubmit,
                loading = state.submitting
            )

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.Center
            ) {
                LinkText(
                    label = "Forgot password?",
                    onClick = { openUrl(context, PASSWORD_RESET_URL) }
                )
            }

            Spacer(Modifier.height(16.dp))

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.Center,
                verticalAlignment = androidx.compose.ui.Alignment.CenterVertically
            ) {
                Text(
                    "New here?",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                LinkText(
                    label = "Register on the website ↗",
                    onClick = { openUrl(context, REGISTER_URL) }
                )
            }
        }
    }
}

private fun errorCopy(kind: LoginErrorKind?, serverMessage: String?): String {
    return when (kind) {
        LoginErrorKind.NETWORK ->
            "Can't reach the server. Check your connection, then tap Sign in to try again."
        LoginErrorKind.INVALID -> serverMessage?.takeIf { it.isNotBlank() }
            ?: "That email and password don't match. Check them and try again."
        null -> ""
    }
}
