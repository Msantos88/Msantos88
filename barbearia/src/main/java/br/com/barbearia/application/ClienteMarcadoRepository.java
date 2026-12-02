package br.com.barbearia.application;

import br.com.barbearia.domain.ClienteMarcado;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

import java.util.List;
import java.util.Optional;

public interface ClienteMarcadoRepository extends JpaRepository<ClienteMarcado, Long> {

    Optional<ClienteMarcado> findByTelefone(String telefone);

    /** Marcação que vale para o cliente: pelo telefone ou pelo e-mail (quem troca um dos dois continua marcado). */
    @Query("select c from ClienteMarcado c where c.telefone = :telefone or c.email = :email")
    List<ClienteMarcado> buscarPorTelefoneOuEmail(@Param("telefone") String telefone, @Param("email") String email);

    List<ClienteMarcado> findAllByOrderByCriadoEmDesc();
}
