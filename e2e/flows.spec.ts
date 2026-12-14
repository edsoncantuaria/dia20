import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAsDemo, setTheme } from './helpers';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

test.use({ viewport: { width: 1280, height: 900 } });

test('fluxo marcar como pago e desfazer', async ({ page }) => {
  await setTheme(page, 'light');
  await loginAsDemo(page);
  await page.goto('/ano/2026/12');
  await page.waitForLoadState('networkidle');

  // Mark as paid (modal)
  const mark = page.getByRole('button', { name: 'Marcar como pago' }).first();
  await expect(mark).toBeVisible();
  await mark.click();

  const dialog = page.getByRole('dialog');
  await expect(dialog).toBeVisible();
  await expect(dialog.getByLabel('Data do pagamento')).toBeVisible();
  await expect(dialog.getByLabel('Valor pago (opcional)')).toBeVisible();

  const valueInput = dialog.getByLabel('Valor pago (opcional)');
  await valueInput.fill('7550');
  await expect(valueInput).toHaveValue(/R\$\s?75,50/);

  await dialog.getByLabel('Observação (opcional)').fill('Pago pelo teste');
  await dialog.getByRole('button', { name: 'Confirmar pagamento' }).click();

  await expect(page.getByRole('status').first()).toContainText('Pagamento registrado.');

  // Undo (menu "…" do pagamento → Desfazer → modal)
  const menuPagamento = page.locator('.pago-ok .exp-menu summary');
  await expect(menuPagamento).toBeVisible();
  await menuPagamento.click();

  const undo = page.getByRole('menuitem', { name: 'Desfazer pagamento' }).first();
  await expect(undo).toBeVisible();
  await undo.click();

  const confirm = page.getByRole('dialog');
  await expect(confirm).toBeVisible();
  await expect(confirm.getByText('voltará a ficar em aberto')).toBeVisible();
  await confirm.getByRole('button', { name: 'Desfazer pagamento' }).click();

  await expect(page.getByRole('status').first()).toContainText('Pagamento desfeito.');
});

test('fluxo completo de recuperação de senha lendo o link do log', async ({ page }) => {
  const logPath = path.resolve(__dirname, '../storage/logs/laravel.log');
  // truncate log so we read only the fresh link
  fs.writeFileSync(logPath, '');

  // Usuário próprio: este fluxo troca a senha e não pode afetar o usuário de demonstração.
  const email = `recupera-${Date.now()}@dia20.example`;
  await page.goto('/registro');
  await page.getByLabel('Nome').fill('Recuperação Teste');
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha', { exact: true }).fill('senha-original-1234');
  await page.getByLabel('Confirmar senha').fill('senha-original-1234');
  await page.getByRole('button', { name: /Criar conta/ }).click();
  await page.waitForURL(/\/onboarding|\/comecar|\/ano\//);
  await page.context().clearCookies();
  fs.writeFileSync(logPath, '');

  await page.goto('/esqueci-senha');
  await page.getByLabel('E-mail').fill(email);
  await page.getByRole('button', { name: 'Enviar link' }).click();

  await expect(page.getByRole('status').first()).toContainText('Link de redefinição de senha enviado');

  // Read the reset link from log
  const log = fs.readFileSync(logPath, 'utf-8');
  const match = log.match(/http:\/\/127\.0\.0\.1:18020\/redefinir-senha\/[^\s"'>]+/);
  expect(match, 'link de redefinição deve estar no log').toBeTruthy();
  const resetUrl = match![0].replace(/\\u0026/g, '&').replace(/&amp;/g, '&');

  await page.goto(resetUrl);
  await expect(page.getByRole('heading', { name: 'Redefinir senha' })).toBeVisible();

  const newPassword = 'nova-senha-12345';
  await page.getByLabel('Nova senha', { exact: true }).fill(newPassword);
  await page.getByLabel('Confirmar nova senha').fill(newPassword);
  await page.getByRole('button', { name: 'Redefinir senha' }).click();

  await expect(page).toHaveURL(/\/entrar/);
  await expect(page.getByRole('status').first()).toContainText('Sua senha foi redefinida.');

  // Login with new password
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha').fill(newPassword);
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL(/\/onboarding|\/ano\/\d{4}/);
  await expect(page.getByRole('link', { name: /Sair|Conta/ }).or(page.getByRole('button', { name: /Sair/ })).first()).toBeVisible();
});
