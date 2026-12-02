<?php
logout();
header('Clear-Site-Data: "cache"');
flash('Você saiu da sua conta.', 'info');
redirect('entrar');
